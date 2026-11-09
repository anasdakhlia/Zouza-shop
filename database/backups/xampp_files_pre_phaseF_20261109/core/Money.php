<?php
/**
 * ZOUZA SHOP - Gestionnaire Monétaire de Haute Précision (Dinars Tunisiens)
 *
 * Traite les calculs monétaires exclusivement en millimes entiers (int)
 * avec une précision stricte à trois décimales (1 DT = 1000 millimes).
 * Interdit formellement les calculs en arithmétique flottante (float)
 * pour éviter toute imprécision binaire IEEE 754.
 */

class Money
{
    /**
     * Plafond maximal de dinars (aligné sur DECIMAL(10,3) de MySQL = 9 999 999.999 DT)
     */
    private const MAX_DINARS = 9999999;

    /**
     * Convertit une valeur décimale SQL en millimes entiers (int)
     * STRICTEMENT SANS AUCUN TYPE OU CAST FLOTTANT.
     *
     * @param string|int $amount Montant décimal (ex: '1.200', '18.500', '0.750', '2')
     * @param bool $allowNegative Autoriser les montants négatifs (défaut: false)
     * @return int Montant en millimes entiers (ex: '1.200' => 1200)
     * @throws InvalidArgumentException Si le format est invalide ou dépasse 3 décimales
     * @throws OverflowException Si le montant dépasse la capacité de stockage
     */
    public static function decimalToMillimes(string|int $amount, bool $allowNegative = false): int
    {
        $str = trim((string)$amount);

        if ($str === '' || $str === '0' || $str === '0.000' || $str === '0.0') {
            return 0;
        }

        // Validation stricte par expression régulière (1 à 3 décimales au maximum)
        $pattern = $allowNegative ? '/^-?\d+(\.\d{1,3})?$/' : '/^\d+(\.\d{1,3})?$/';
        if (!preg_match($pattern, $str)) {
            throw new InvalidArgumentException(
                "Format monétaire invalide : '{$str}'. Format attendu : nombre positif avec 3 décimales au maximum (ex: 1.200)."
            );
        }

        $isNegative = str_starts_with($str, '-');
        if ($isNegative) {
            $str = substr($str, 1);
        }

        $parts = explode('.', $str, 2);
        $dinars = (int)$parts[0];

        // Contrôle anti-dépassement de capacité
        if ($dinars > self::MAX_DINARS) {
            throw new OverflowException("Dépassement de capacité monétaire : '{$str}' dépasse le plafond autorisé.");
        }

        // Normalisation exacte des décimales en chaîne de 3 chiffres
        $decPart = substr($parts[1] ?? '0', 0, 3);
        $decPadded = str_pad($decPart, 3, '0', STR_PAD_RIGHT);
        $millimes = (int)$decPadded;

        $totalMillimes = ($dinars * 1000) + $millimes;
        return $isNegative ? -$totalMillimes : $totalMillimes;
    }

    /**
     * Convertit un entier de millimes en chaîne décimale SQL (ex: 8100 => '8.100')
     * STRICTEMENT SANS AUCUNE DIVISION FLOTTANTE (utilise intdiv et modulo entier).
     *
     * @param int $millimes
     * @return string Chaîne décimale au format 'X.YYY'
     */
    public static function millimesToDecimal(int $millimes): string
    {
        $isNegative = ($millimes < 0);
        $abs = abs($millimes);

        $dinars    = intdiv($abs, 1000); // Division entière stricte
        $remainder = $abs % 1000;        // Reste entier strict (millimes)

        $formatted = sprintf('%d.%03d', $dinars, $remainder);
        return $isNegative ? '-' . $formatted : $formatted;
    }

    /**
     * Multiplie un prix unitaire par une quantité entière : (int) * (int) = (int)
     *
     * @param string|int $unitDecimal Prix unitaire (ex: '1.200')
     * @param int $quantity Quantité d'articles (ex: 3)
     * @return string Résultat décimal (ex: '3.600')
     */
    public static function multiply(string|int $unitDecimal, int $quantity): string
    {
        if ($quantity < 0) {
            throw new InvalidArgumentException("La quantité ne peut pas être négative ({$quantity}).");
        }

        $unitMillimes = self::decimalToMillimes($unitDecimal);
        $totalMillimes = $unitMillimes * $quantity;

        return self::millimesToDecimal($totalMillimes);
    }

    /**
     * Additionne une liste de montants décimaux sans dérive flottante
     *
     * @param string|int ...$decimals Liste de montants à sommer
     * @return string Montant total au format décimal
     */
    public static function sum(string|int ...$decimals): string
    {
        $totalMillimes = 0;
        foreach ($decimals as $dec) {
            $totalMillimes += self::decimalToMillimes($dec, true);
        }

        return self::millimesToDecimal($totalMillimes);
    }

    /**
     * Formate un montant décimal ou en millimes pour affichage convivial (ex: '8.100 DT')
     *
     * @param string|int $amount Montant décimal (ex: '8.100') ou millimes entiers
     * @param bool $isMillimes Si true, l'argument est déjà en millimes entiers
     * @return string
     */
    public static function format(string|int $amount, bool $isMillimes = false): string
    {
        $symbol = defined('APP_CURRENCY_SYMBOL') ? APP_CURRENCY_SYMBOL : 'DT';

        if ($isMillimes) {
            $dec = self::millimesToDecimal((int)$amount);
        } else {
            $millimes = self::decimalToMillimes($amount);
            $dec = self::millimesToDecimal($millimes);
        }

        // Séparation des milliers pour lisibilité (ex: '1 250.500 DT')
        $parts = explode('.', $dec, 2);
        $formattedDinars = number_format((int)$parts[0], 0, '.', ' ');

        return $formattedDinars . '.' . ($parts[1] ?? '000') . ' ' . $symbol;
    }

    /**
     * Compare deux montants monétaires
     *
     * @param string|int $a
     * @param string|int $b
     * @return int -1 si a < b, 0 si a == b, 1 si a > b
     */
    public static function compare(string|int $a, string|int $b): int
    {
        $millimesA = self::decimalToMillimes($a, true);
        $millimesB = self::decimalToMillimes($b, true);

        return $millimesA <=> $millimesB;
    }
}

