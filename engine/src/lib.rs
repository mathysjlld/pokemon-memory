//! Moteur du Memory des 150 — compilé en WebAssembly.
//!
//! Le moteur détient TOUTES les règles : tirage des Pokémon, mélange du plateau,
//! retournement, détection des paires, tours en mode 2 joueurs.
//! Le JavaScript ne fait qu'afficher et transmettre les clics.
//!
//! Interface : fonctions `extern "C"` qui ne manipulent que des entiers,
//! ce qui évite toute dépendance (pas de wasm-bindgen).

use std::cell::RefCell;

pub const TOTAL_POKEMON: u32 = 150;
pub const MAX_PAIRS: u32 = 32;

/// Codes renvoyés par `flip`.
pub const FLIP_INVALID: i32 = -1; // clic ignoré (carte déjà visible, plateau verrouillé…)
pub const FLIP_FIRST: i32 = 1; // première carte du tour
pub const FLIP_MATCH: i32 = 2; // paire trouvée
pub const FLIP_MISS: i32 = 3; // pas une paire : appeler `hide()` après l'animation
pub const FLIP_WIN: i32 = 4; // paire trouvée ET partie terminée

/// Générateur pseudo-aléatoire xorshift64* (suffisant pour un jeu, PAS pour de la crypto).
struct Rng(u64);
impl Rng {
    fn new(seed: u64) -> Self {
        Rng(if seed == 0 { 0x9E37_79B9_7F4A_7C15 } else { seed })
    }
    fn next(&mut self) -> u64 {
        let mut x = self.0;
        x ^= x >> 12;
        x ^= x << 25;
        x ^= x >> 27;
        self.0 = x;
        x.wrapping_mul(0x2545_F491_4F6C_DD1D)
    }
    fn below(&mut self, n: usize) -> usize {
        (self.next() % n as u64) as usize
    }
    fn shuffle<T>(&mut self, v: &mut [T]) {
        for i in (1..v.len()).rev() {
            let j = self.below(i + 1);
            v.swap(i, j);
        }
    }
}

#[derive(Clone, Copy)]
struct Card {
    pokemon: u32,
    matched: bool,
}

pub struct Game {
    owned: [bool; TOTAL_POKEMON as usize + 1],
    cards: Vec<Card>,
    picked: Vec<u32>,
    open: Vec<usize>,
    locked: bool,
    moves: u32,
    found: u32,
    pairs: u32,
    players: u32,
    turn: u32,
    scores: [u32; 2],
}

impl Game {
    fn empty() -> Self {
        Game {
            owned: [false; TOTAL_POKEMON as usize + 1],
            cards: Vec::new(),
            picked: Vec::new(),
            open: Vec::new(),
            locked: false,
            moves: 0,
            found: 0,
            pairs: 0,
            players: 1,
            turn: 0,
            scores: [0; 2],
        }
    }

    /// Nouvelle partie. ~70 % des Pokémon tirés sont pris parmi ceux pas encore attrapés,
    /// pour faire progresser le Pokédex.
    pub fn start(&mut self, pairs: u32, players: u32, seed: u64) {
        let pairs = pairs.clamp(2, MAX_PAIRS);
        let mut rng = Rng::new(seed);

        let mut all: Vec<u32> = (1..=TOTAL_POKEMON).collect();
        rng.shuffle(&mut all);
        let (mut missing, owned): (Vec<u32>, Vec<u32>) =
            all.into_iter().partition(|&id| !self.owned[id as usize]);
        let want_missing = ((pairs * 7 + 9) / 10) as usize; // arrondi supérieur de 70 %
        let take = want_missing.min(missing.len());
        let rest = missing.split_off(take);
        let mut picked: Vec<u32> = missing
            .into_iter()
            .chain(owned)
            .chain(rest)
            .take(pairs as usize)
            .collect();
        rng.shuffle(&mut picked);

        let mut cards: Vec<Card> = picked
            .iter()
            .flat_map(|&p| [Card { pokemon: p, matched: false }; 2])
            .collect();
        rng.shuffle(&mut cards);

        self.picked = picked;
        self.cards = cards;
        self.open.clear();
        self.locked = false;
        self.moves = 0;
        self.found = 0;
        self.pairs = pairs;
        self.players = players.clamp(1, 2);
        self.turn = 0;
        self.scores = [0; 2];
    }

    pub fn flip(&mut self, i: usize) -> i32 {
        if self.locked || i >= self.cards.len() || self.cards[i].matched || self.open.contains(&i) {
            return FLIP_INVALID;
        }
        self.open.push(i);
        if self.open.len() == 1 {
            return FLIP_FIRST;
        }
        self.moves += 1;
        let (a, b) = (self.open[0], self.open[1]);
        if self.cards[a].pokemon == self.cards[b].pokemon {
            self.cards[a].matched = true;
            self.cards[b].matched = true;
            self.found += 1;
            self.scores[self.turn as usize] += 1;
            self.open.clear();
            if self.found == self.pairs { FLIP_WIN } else { FLIP_MATCH }
        } else {
            self.locked = true; // on attend `hide()` : impossible de cliquer pendant l'animation
            FLIP_MISS
        }
    }

    /// Recache les deux cartes ratées et passe la main en mode 2 joueurs.
    pub fn hide(&mut self) {
        if !self.locked {
            return;
        }
        self.open.clear();
        self.locked = false;
        if self.players == 2 {
            self.turn = 1 - self.turn;
        }
    }
}

thread_local! {
    static GAME: RefCell<Game> = RefCell::new(Game::empty());
}
fn with<R>(f: impl FnOnce(&mut Game) -> R) -> R {
    GAME.with(|g| f(&mut g.borrow_mut()))
}

// ---------- Interface exportée vers JavaScript ----------

#[unsafe(no_mangle)]
pub extern "C" fn clear_owned() {
    with(|g| g.owned = [false; TOTAL_POKEMON as usize + 1]);
}
#[unsafe(no_mangle)]
pub extern "C" fn set_owned(id: u32) {
    if (1..=TOTAL_POKEMON).contains(&id) {
        with(|g| g.owned[id as usize] = true);
    }
}
/// La graine 64 bits est passée en deux moitiés (JS ↔ wasm : u32 plus simple que BigInt).
#[unsafe(no_mangle)]
pub extern "C" fn new_game(pairs: u32, players: u32, seed_lo: u32, seed_hi: u32) {
    let seed = ((seed_hi as u64) << 32) | seed_lo as u64;
    with(|g| g.start(pairs, players, seed));
}
#[unsafe(no_mangle)]
pub extern "C" fn flip(i: u32) -> i32 { with(|g| g.flip(i as usize)) }
#[unsafe(no_mangle)]
pub extern "C" fn hide() { with(|g| g.hide()) }
#[unsafe(no_mangle)]
pub extern "C" fn card_count() -> u32 { with(|g| g.cards.len() as u32) }
#[unsafe(no_mangle)]
pub extern "C" fn card_pokemon(i: u32) -> u32 {
    with(|g| g.cards.get(i as usize).map_or(0, |c| c.pokemon))
}
#[unsafe(no_mangle)]
pub extern "C" fn picked(i: u32) -> u32 { with(|g| g.picked.get(i as usize).copied().unwrap_or(0)) }
#[unsafe(no_mangle)]
pub extern "C" fn moves() -> u32 { with(|g| g.moves) }
#[unsafe(no_mangle)]
pub extern "C" fn found() -> u32 { with(|g| g.found) }
#[unsafe(no_mangle)]
pub extern "C" fn pairs() -> u32 { with(|g| g.pairs) }
#[unsafe(no_mangle)]
pub extern "C" fn current_player() -> u32 { with(|g| g.turn) }
#[unsafe(no_mangle)]
pub extern "C" fn player_score(p: u32) -> u32 { with(|g| g.scores.get(p as usize).copied().unwrap_or(0)) }

// ---------- Tests (cargo test) ----------
#[cfg(test)]
mod tests {
    use super::*;

    fn game(pairs: u32, players: u32, seed: u64) -> Game {
        let mut g = Game::empty();
        g.start(pairs, players, seed);
        g
    }
    fn partner(g: &Game, i: usize) -> usize {
        (0..g.cards.len()).find(|&j| j != i && g.cards[j].pokemon == g.cards[i].pokemon).unwrap()
    }

    #[test]
    fn plateau_contient_exactement_des_paires() {
        for pairs in [6, 10, 15, 21, 32] {
            let g = game(pairs, 1, 42);
            assert_eq!(g.cards.len() as u32, pairs * 2);
            for c in &g.cards {
                assert!((1..=150).contains(&c.pokemon));
                assert_eq!(g.cards.iter().filter(|d| d.pokemon == c.pokemon).count(), 2);
            }
        }
    }

    #[test]
    fn meme_graine_meme_plateau() {
        let a: Vec<u32> = game(10, 1, 7).cards.iter().map(|c| c.pokemon).collect();
        let b: Vec<u32> = game(10, 1, 7).cards.iter().map(|c| c.pokemon).collect();
        let c: Vec<u32> = game(10, 1, 8).cards.iter().map(|c| c.pokemon).collect();
        assert_eq!(a, b);
        assert_ne!(a, c);
    }

    #[test]
    fn partie_parfaite() {
        let mut g = game(6, 1, 1);
        let mut last = 0;
        for i in 0..g.cards.len() {
            if g.cards[i].matched { continue; }
            let j = partner(&g, i);
            assert_eq!(g.flip(i), FLIP_FIRST);
            last = g.flip(j);
        }
        assert_eq!(last, FLIP_WIN);
        assert_eq!(g.moves, 6);
        assert_eq!(g.found, 6);
    }

    #[test]
    fn erreur_verrouille_puis_change_de_joueur() {
        let mut g = game(6, 2, 3);
        let other = (1..g.cards.len()).find(|&j| g.cards[j].pokemon != g.cards[0].pokemon).unwrap();
        g.flip(0);
        assert_eq!(g.flip(other), FLIP_MISS);
        assert_eq!(g.flip(partner(&g, 0)), FLIP_INVALID, "plateau verrouillé");
        g.hide();
        assert_eq!(g.turn, 1);
        assert_eq!(g.moves, 1);
    }

    #[test]
    fn clics_invalides_ignores() {
        let mut g = game(6, 1, 5);
        assert_eq!(g.flip(999), FLIP_INVALID);
        g.flip(0);
        assert_eq!(g.flip(0), FLIP_INVALID, "même carte deux fois");
        assert_eq!(g.moves, 0);
    }

    #[test]
    fn priorite_aux_pokemon_manquants() {
        let mut g = Game::empty();
        for id in 1..=140 { g.owned[id] = true; } // il n'en manque que 10
        g.start(10, 1, 9);
        let nouveaux = g.picked.iter().filter(|&&p| p > 140).count();
        assert_eq!(nouveaux, 7, "70 % de 10 paires = 7 manquants");
    }
}
