<?php
// crypto.php — Chiffrement AES-256-CBC "en transit"
// Le serveur peut déchiffrer (nécessaire pour la détection de mots-clés et la supervision admin)

define('CRYPTO_KEY', 'TraceChat_Examen_2026_CleSecrete_32car');

function encryptMessage($plaintext) {
    if ($plaintext === null || $plaintext === '') return null;
    $key = substr(hash('sha256', CRYPTO_KEY, true), 0, 32);
    $iv  = openssl_random_pseudo_bytes(16);
    $encrypted = openssl_encrypt($plaintext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return base64_encode($iv . $encrypted);
}

function decryptMessage($encoded) {
    if (!$encoded) return '';
    $key  = substr(hash('sha256', CRYPTO_KEY, true), 0, 32);
    $data = base64_decode($encoded);
    if ($data === false || strlen($data) < 16) return '';
    $iv        = substr($data, 0, 16);
    $encrypted = substr($data, 16);
    $decrypted = openssl_decrypt($encrypted, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return $decrypted !== false ? $decrypted : '';
}

// Liste fixe de mots-clés suspects
function getSuspiciousKeywords() {
    return [
        'arnaque', 'escroquerie', 'drogue', 'cocaïne', 'héroïne',
        'virus', 'malware', 'piratage', 'hack', 'pirater',
        'arme', 'pistolet', 'fusil', 'bombe', 'explosif',
        'mot de passe', 'carte bancaire', 'cvv', 'paypal hack',
        'vente illégale', 'trafic', 'contrefaçon', 'kidnapping'
    ];
}

function detectKeyword($text) {
    if (!$text) return null;
    $text = mb_strtolower($text);
    foreach (getSuspiciousKeywords() as $kw) {
        if (mb_stripos($text, $kw) !== false) {
            return $kw;
        }
    }
    return null;
}
