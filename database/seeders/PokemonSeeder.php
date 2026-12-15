<?php

namespace Database\Seeders;

use App\Models\Pokemon;
use Illuminate\Database\Seeder;

class PokemonSeeder extends Seeder
{
    /** Les 150 premiers Pokémon : nom français + type principal. */
    private const DATA = [
        'Bulbizarre:plante', 'Herbizarre:plante', 'Florizarre:plante', 'Salamèche:feu', 'Reptincel:feu',
        'Dracaufeu:feu', 'Carapuce:eau', 'Carabaffe:eau', 'Tortank:eau', 'Chenipan:insecte',
        'Chrysacier:insecte', 'Papilusion:insecte', 'Aspicot:insecte', 'Coconfort:insecte', 'Dardargnan:insecte',
        'Roucool:normal', 'Roucoups:normal', 'Roucarnage:normal', 'Rattata:normal', 'Rattatac:normal',
        'Piafabec:normal', 'Rapasdepic:normal', 'Abo:poison', 'Arbok:poison', 'Pikachu:electrik',
        'Raichu:electrik', 'Sabelette:sol', 'Sablaireau:sol', 'Nidoran♀:poison', 'Nidorina:poison',
        'Nidoqueen:poison', 'Nidoran♂:poison', 'Nidorino:poison', 'Nidoking:poison', 'Mélofée:fee',
        'Mélodelfe:fee', 'Goupix:feu', 'Feunard:feu', 'Rondoudou:normal', 'Grodoudou:normal',
        'Nosferapti:poison', 'Nosferalto:poison', 'Mystherbe:plante', 'Ortide:plante', 'Rafflesia:plante',
        'Paras:insecte', 'Parasect:insecte', 'Mimitoss:insecte', 'Aéromite:insecte', 'Taupiqueur:sol',
        'Triopikeur:sol', 'Miaouss:normal', 'Persian:normal', 'Psykokwak:eau', 'Akwakwak:eau',
        'Férosinge:combat', 'Colossinge:combat', 'Caninos:feu', 'Arcanin:feu', 'Ptitard:eau',
        'Têtarte:eau', 'Tartard:eau', 'Abra:psy', 'Kadabra:psy', 'Alakazam:psy',
        'Machoc:combat', 'Machopeur:combat', 'Mackogneur:combat', 'Chétiflor:plante', 'Boustiflor:plante',
        'Empiflor:plante', 'Tentacool:eau', 'Tentacruel:eau', 'Racaillou:roche', 'Gravalanch:roche',
        'Grolem:roche', 'Ponyta:feu', 'Galopa:feu', 'Ramoloss:eau', 'Flagadoss:eau',
        'Magnéti:electrik', 'Magnéton:electrik', 'Canarticho:normal', 'Doduo:normal', 'Dodrio:normal',
        'Otaria:eau', 'Lamantine:eau', 'Tadmorv:poison', 'Grotadmorv:poison', 'Kokiyas:eau',
        'Crustabri:eau', 'Fantominus:spectre', 'Spectrum:spectre', 'Ectoplasma:spectre', 'Onix:roche',
        'Soporifik:psy', 'Hypnomade:psy', 'Krabby:eau', 'Krabboss:eau', 'Voltorbe:electrik',
        'Électrode:electrik', 'Noeunoeuf:plante', 'Noadkoko:plante', 'Osselait:sol', 'Ossatueur:sol',
        'Kicklee:combat', 'Tygnon:combat', 'Excelangue:normal', 'Smogo:poison', 'Smogogo:poison',
        'Rhinocorne:sol', 'Rhinoféros:sol', 'Leveinard:normal', 'Saquedeneu:plante', 'Kangourex:normal',
        'Hypotrempe:eau', 'Hypocéan:eau', 'Poissirène:eau', 'Poissoroy:eau', 'Stari:eau',
        'Staross:eau', 'M. Mime:psy', 'Insécateur:insecte', 'Lippoutou:glace', 'Élektek:electrik',
        'Magmar:feu', 'Scarabrute:insecte', 'Tauros:normal', 'Magicarpe:eau', 'Léviator:eau',
        'Lokhlass:eau', 'Métamorph:normal', 'Évoli:normal', 'Aquali:eau', 'Voltali:electrik',
        'Pyroli:feu', 'Porygon:normal', 'Amonita:roche', 'Amonistar:roche', 'Kabuto:roche',
        'Kabutops:roche', 'Ptéra:roche', 'Ronflex:normal', 'Artikodin:glace', 'Électhor:electrik',
        'Sulfura:feu', 'Minidraco:dragon', 'Draco:dragon', 'Dracolosse:dragon', 'Mewtwo:psy',
    ];

    public function run(): void
    {
        $rows = [];
        foreach (self::DATA as $i => $entry) {
            [$name, $type] = explode(':', $entry);
            $rows[] = ['id' => $i + 1, 'name' => $name, 'type' => $type];
        }
        Pokemon::upsert($rows, ['id'], ['name', 'type']);
    }
}
