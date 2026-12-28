<?php
/**
 * Handler du formulaire de contact — A Portée de Pattes
 * Déployé sur l'hébergement OVH mutualisé (PHP natif).
 *
 * Sécurité :
 *  - Honeypot anti-spam (champ « siteweb » doit rester vide)
 *  - Rate limiting simple par fichier temporaire (max 5 envois / 10 min / IP)
 *  - Validation et nettoyage de toutes les entrées
 *  - En-têtes e-mail durcis contre l'injection
 *
 * Configuration (à définir dans le panneau OVH « Variables d'environnement »,
 * ou dans un fichier .env non versionné en production) :
 *  - APP_CONTACT_EMAIL  : adresse destinataire (ex. contact@aporteedepattes.fr)
 *  - APP_CONTACT_FROM   : adresse expéditeur SMTP autorisée par OVH
 */

declare(strict_types=1);

// ---------------------------------------------------------------------------
// Configuration
// ---------------------------------------------------------------------------
$destinataire = getenv('APP_CONTACT_EMAIL') ?: 'contact@aporteedepattes.fr';
$expediteur   = getenv('APP_CONTACT_FROM')   ?: 'noreply@aporteedepattes.fr';
$ratelimitDir = sys_get_temp_dir() . '/apdp-rl';

// ---------------------------------------------------------------------------
// Réponses JSON
// ---------------------------------------------------------------------------
function repondre(int $code, string $message): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => $code === 200, 'message' => $message]);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    repondre(405, 'Méthode non autorisée.');
}

// ---------------------------------------------------------------------------
// Rate limiting : 5 envois maximum toutes les 10 minutes par IP
// ---------------------------------------------------------------------------
if (!is_dir($ratelimitDir)) {
    @mkdir($ratelimitDir, 0770, true);
}
$ip        = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'inconnue');
$fichierIp = $ratelimitDir . '/' . $ip . '.json';
$now       = time();
$envois    = [];
if (is_file($fichierIp)) {
    $envois = array_filter(
        json_decode((string) file_get_contents($fichierIp), true) ?: [],
        fn(int $t): bool => $t > $now - 600
    );
    if (count($envois) >= 5) {
        repondre(429, 'Trop de messages envoyés. Merci de réessayer dans quelques minutes.');
    }
}

// ---------------------------------------------------------------------------
// Nettoyage des entrées
// ---------------------------------------------------------------------------
function clean(string $v): string {
    return trim(strip_tags($v));
}

$nom     = clean($_POST['nom'] ?? '');
$email   = clean($_POST['email'] ?? '');
$tel     = clean($_POST['telephone'] ?? '');
$message = clean($_POST['message'] ?? '');
$honeypot = clean($_POST['siteweb'] ?? '');

// Honeypot rempli => bot : on fait semblant de réussir.
if ($honeypot !== '') {
    repondre(200, 'Message envoyé.');
}

if ($nom === '' || mb_strlen($nom) > 100) {
    repondre(400, 'Merci d’indiquer votre nom.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
    repondre(400, 'Adresse e-mail invalide.');
}
if ($tel !== '' && !preg_match('/^[0-9 +.()-]{4,20}$/', $tel)) {
    repondre(400, 'Numéro de téléphone invalide.');
}
if ($message === '' || mb_strlen($message) > 3000) {
    repondre(400, 'Votre message est vide ou trop long.');
}
if (empty($_POST['consentement'])) {
    repondre(400, 'Merci d’accepter le traitement de vos données.');
}

// ---------------------------------------------------------------------------
// Envoi de l'e-mail
// ---------------------------------------------------------------------------
$sujet = 'Contact site — ' . $nom;
$corps = "Nouveau message depuis aporteedepattes.fr\n\n"
       . "Nom : {$nom}\n"
       . "E-mail : {$email}\n"
       . ($tel !== '' ? "Téléphone : {$tel}\n" : '')
       . "\nMessage :\n{$message}\n";
$corps = mb_encode_encoding($corps, 'UTF-8', 'UTF-8');

$entetes = [
    'From'         => 'A Portee de Pattes <' . $expediteur . '>',
    'Reply-To'     => $email,
    'MIME-Version' => '1.0',
    'Content-Type' => 'text/plain; charset=UTF-8',
    'X-Mailer'     => 'PHP',
];

$ok = false;
try {
    $ok = mail($destinataire, '=?UTF-8?B?' . base64_encode($sujet) . '?=', $corps, $entetes);
} catch (Throwable $e) {
    $ok = false;
}

if (!$ok) {
    error_log('Échec envoi formulaire contact (IP masquée).');
    repondre(500, 'Erreur lors de l’envoi. Merci de réessayer plus tard.');
}

// Journalise l'envoi pour le rate limiting.
$envois[] = $now;
@file_put_contents($fichierIp, json_encode(array_values($envois)));

repondre(200, 'Message envoyé. Je vous réponds très vite !');
