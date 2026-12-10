<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Unit;
use App\Models\Ingredient;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Gli ingredienti della demo online: pochi, con nomi diversi e prezzi sempre uguali.
 * A differenza di IngredientSeeder (20.000 righe per i benchmark) gira anche in produzione.
 */
final class DemoIngredientSeeder extends Seeder
{
    /**
     * Il prezzo è in centesimi di euro per unità (al kg, al litro, al grammo o al pezzo).
     * Sono prezzi indicativi, non un listino: servono a far sembrare vera la demo.
     * Controllati il 10 dicembre 2026: farina, burro, latte, cioccolato fondente, miele e
     * olio extra vergine su Open Prices (negozi italiani) e, per il burro, su una classifica
     * di ottobre 2026; il listino all'ingrosso di Firenze (luglio 2026) per farine e frutta secca.
     * Cioccolato al latte e bianco, miele di acacia e pistacchi sono stime allineate a quelle
     * controllate. Tutti gli altri prezzi sono stime.
     *
     * @var list<array{name: string, unit: Unit, price_cents: int}>
     */
    public const INGREDIENTS = [
        ['name' => 'farina 00', 'unit' => Unit::Kilogram, 'price_cents' => 100],
        ['name' => 'farina integrale', 'unit' => Unit::Kilogram, 'price_cents' => 110],
        ['name' => 'farina manitoba', 'unit' => Unit::Kilogram, 'price_cents' => 140],
        ['name' => 'burro salato', 'unit' => Unit::Kilogram, 'price_cents' => 1400],
        ['name' => 'burro dolce', 'unit' => Unit::Kilogram, 'price_cents' => 1400],
        ['name' => 'zucchero semolato', 'unit' => Unit::Kilogram, 'price_cents' => 110],
        ['name' => 'zucchero a velo', 'unit' => Unit::Kilogram, 'price_cents' => 160],
        ['name' => 'zucchero di canna', 'unit' => Unit::Kilogram, 'price_cents' => 220],
        ['name' => 'uova', 'unit' => Unit::Piece, 'price_cents' => 30],
        ['name' => 'latte intero', 'unit' => Unit::Liter, 'price_cents' => 160],
        ['name' => 'latte parzialmente scremato', 'unit' => Unit::Liter, 'price_cents' => 150],
        ['name' => 'latte di soia', 'unit' => Unit::Liter, 'price_cents' => 190],
        ['name' => 'sale fino', 'unit' => Unit::Kilogram, 'price_cents' => 60],
        ['name' => 'sale grosso', 'unit' => Unit::Kilogram, 'price_cents' => 50],
        ['name' => 'sale affumicato', 'unit' => Unit::Kilogram, 'price_cents' => 1800],
        ['name' => 'lievito di birra', 'unit' => Unit::Kilogram, 'price_cents' => 600],
        ['name' => 'lievito madre', 'unit' => Unit::Kilogram, 'price_cents' => 1000],
        ['name' => 'lievito istantaneo', 'unit' => Unit::Kilogram, 'price_cents' => 1500],
        ['name' => 'cioccolato fondente', 'unit' => Unit::Kilogram, 'price_cents' => 1900],
        ['name' => 'cioccolato al latte', 'unit' => Unit::Kilogram, 'price_cents' => 1700],
        ['name' => 'cioccolato bianco', 'unit' => Unit::Kilogram, 'price_cents' => 1800],
        ['name' => 'panna fresca', 'unit' => Unit::Liter, 'price_cents' => 450],
        ['name' => 'panna vegetale', 'unit' => Unit::Liter, 'price_cents' => 350],
        ['name' => 'mascarpone', 'unit' => Unit::Kilogram, 'price_cents' => 800],
        ['name' => 'ricotta vaccina', 'unit' => Unit::Kilogram, 'price_cents' => 700],
        ['name' => 'ricotta di pecora', 'unit' => Unit::Kilogram, 'price_cents' => 1000],
        ['name' => 'mandorle pelate', 'unit' => Unit::Kilogram, 'price_cents' => 1400],
        ['name' => 'mandorle a lamelle', 'unit' => Unit::Kilogram, 'price_cents' => 1600],
        ['name' => 'mandorle in polvere', 'unit' => Unit::Kilogram, 'price_cents' => 1500],
        ['name' => 'nocciole tostate', 'unit' => Unit::Kilogram, 'price_cents' => 1800],
        ['name' => 'nocciole in polvere', 'unit' => Unit::Kilogram, 'price_cents' => 1700],
        ['name' => 'pistacchi sgusciati', 'unit' => Unit::Kilogram, 'price_cents' => 2000],
        ['name' => 'pistacchi in polvere', 'unit' => Unit::Kilogram, 'price_cents' => 2300],
        ['name' => 'cacao amaro', 'unit' => Unit::Kilogram, 'price_cents' => 1000],
        ['name' => 'cacao olandese', 'unit' => Unit::Kilogram, 'price_cents' => 1400],
        ['name' => 'miele millefiori', 'unit' => Unit::Kilogram, 'price_cents' => 1200],
        ['name' => 'miele di acacia', 'unit' => Unit::Kilogram, 'price_cents' => 1400],
        ['name' => 'olio extra vergine', 'unit' => Unit::Liter, 'price_cents' => 900],
        ['name' => 'olio di semi', 'unit' => Unit::Liter, 'price_cents' => 250],
        ['name' => 'vaniglia bacche', 'unit' => Unit::Gram, 'price_cents' => 55],
        ['name' => 'vaniglia estratto', 'unit' => Unit::Gram, 'price_cents' => 20],
        ['name' => 'cannella in polvere', 'unit' => Unit::Kilogram, 'price_cents' => 2500],
        ['name' => 'cannella in stecche', 'unit' => Unit::Kilogram, 'price_cents' => 3500],
        ['name' => 'limone non trattato', 'unit' => Unit::Piece, 'price_cents' => 40],
        ['name' => 'limone biologico', 'unit' => Unit::Piece, 'price_cents' => 50],
        ['name' => 'arancia biologica', 'unit' => Unit::Piece, 'price_cents' => 55],
        ['name' => 'arancia non trattata', 'unit' => Unit::Piece, 'price_cents' => 45],
        ['name' => 'fragole surgelate', 'unit' => Unit::Kilogram, 'price_cents' => 600],
        ['name' => 'fragole fresche', 'unit' => Unit::Kilogram, 'price_cents' => 700],
        ['name' => 'lamponi surgelati', 'unit' => Unit::Kilogram, 'price_cents' => 1200],
        ['name' => 'lamponi freschi', 'unit' => Unit::Kilogram, 'price_cents' => 2500],
        ['name' => 'mele golden', 'unit' => Unit::Kilogram, 'price_cents' => 200],
        ['name' => 'mele renette', 'unit' => Unit::Kilogram, 'price_cents' => 250],
        ['name' => 'pere williams', 'unit' => Unit::Kilogram, 'price_cents' => 280],
        ['name' => 'pere abate', 'unit' => Unit::Kilogram, 'price_cents' => 270],
        ['name' => 'albicocche sciroppate', 'unit' => Unit::Kilogram, 'price_cents' => 400],
        ['name' => 'albicocche fresche', 'unit' => Unit::Kilogram, 'price_cents' => 350],
        ['name' => 'amido di mais', 'unit' => Unit::Kilogram, 'price_cents' => 300],
        ['name' => 'amido di patate', 'unit' => Unit::Kilogram, 'price_cents' => 320],
        ['name' => 'gelatina in fogli', 'unit' => Unit::Kilogram, 'price_cents' => 3000],
        ['name' => 'gelatina in polvere', 'unit' => Unit::Kilogram, 'price_cents' => 2200],
        ['name' => 'strutto', 'unit' => Unit::Kilogram, 'price_cents' => 400],
        ['name' => 'pomodoro pelati', 'unit' => Unit::Kilogram, 'price_cents' => 220],
        ['name' => 'pomodoro passata', 'unit' => Unit::Kilogram, 'price_cents' => 200],
        ['name' => 'basilico fresco', 'unit' => Unit::Kilogram, 'price_cents' => 3000],
        ['name' => 'basilico secco', 'unit' => Unit::Kilogram, 'price_cents' => 4000],
        ['name' => 'origano secco', 'unit' => Unit::Kilogram, 'price_cents' => 3500],
        ['name' => 'origano in foglie', 'unit' => Unit::Kilogram, 'price_cents' => 4500],
        ['name' => 'rum scuro', 'unit' => Unit::Liter, 'price_cents' => 2200],
        ['name' => 'rum bianco', 'unit' => Unit::Liter, 'price_cents' => 2000],
        ['name' => 'marsala fine', 'unit' => Unit::Liter, 'price_cents' => 700],
        ['name' => 'marsala superiore', 'unit' => Unit::Liter, 'price_cents' => 1000],
        ['name' => 'caffè in grani', 'unit' => Unit::Kilogram, 'price_cents' => 1500],
        ['name' => 'caffè macinato', 'unit' => Unit::Kilogram, 'price_cents' => 1400],
        ['name' => 'crema di nocciole', 'unit' => Unit::Kilogram, 'price_cents' => 1200],
        ['name' => 'sciroppo di glucosio', 'unit' => Unit::Kilogram, 'price_cents' => 400],
        ['name' => 'semola di grano duro', 'unit' => Unit::Kilogram, 'price_cents' => 130],
        ['name' => 'semola rimacinata', 'unit' => Unit::Kilogram, 'price_cents' => 140],
        ['name' => 'orzo perlato', 'unit' => Unit::Kilogram, 'price_cents' => 250],
        ['name' => 'orzo mondo', 'unit' => Unit::Kilogram, 'price_cents' => 300],
    ];

    public function run(): void
    {
        // Con la tabella già piena il seeder si ferma: così, lanciato due volte, non crea doppioni.
        if (Ingredient::query()->exists()) {
            throw new RuntimeException('DemoIngredientSeeder runs only on an empty ingredients table.');
        }

        foreach (self::INGREDIENTS as $ingredient) {
            Ingredient::create($ingredient);
        }
    }
}
