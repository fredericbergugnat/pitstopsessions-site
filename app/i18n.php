<?php
// English / French. The choice is shared with the public site through the ps_lang cookie.

function lang(): string
{
    static $l = null;
    if ($l) return $l;
    if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'fr'], true)) {
        $l = $_GET['lang'];
        setcookie('ps_lang', $l, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax', 'secure' => is_https()]);
    } elseif (in_array($_COOKIE['ps_lang'] ?? '', ['en', 'fr'], true)) {
        $l = $_COOKIE['ps_lang'];
    } else {
        $l = str_starts_with(strtolower($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''), 'fr') ? 'fr' : 'en';
    }
    return $l;
}

function t(string $key, array $vars = []): string
{
    static $T = [
        'login' => ['Log in', 'Se connecter'],
        'logout' => ['Log out', 'Se déconnecter'],
        'register' => ['Create an account', 'Créer un compte'],
        'account' => ['My account', 'Mon compte'],
        'admin' => ['Admin', 'Admin'],
        'name' => ['Your name', 'Ton nom'],
        'email' => ['Email', 'E-mail'],
        'password' => ['Password', 'Mot de passe'],
        'password_new' => ['New password', 'Nouveau mot de passe'],
        'password_hint' => ['At least 10 characters.', 'Au moins 10 caractères.'],
        'google' => ['Continue with Google', 'Continuer avec Google'],
        'or' => ['or', 'ou'],
        'no_account' => ['No account yet?', 'Pas encore de compte ?'],
        'have_account' => ['Already have an account?', 'Déjà un compte ?'],
        'forgot' => ['Forgot your password?', 'Mot de passe oublié ?'],
        'forgot_title' => ['Reset your password', 'Réinitialiser ton mot de passe'],
        'forgot_intro' => ['Enter your email and we will send you a link to choose a new password.', 'Entre ton e-mail, on t\'envoie un lien pour choisir un nouveau mot de passe.'],
        'send_link' => ['Send the link', 'Envoyer le lien'],
        'forgot_sent' => ['If an account exists for this email, a link is on its way. It works for one hour.', 'Si un compte existe pour cet e-mail, un lien est en route. Il est valable une heure.'],
        'reset_title' => ['Choose a new password', 'Choisis un nouveau mot de passe'],
        'save_password' => ['Save my password', 'Enregistrer mon mot de passe'],
        'bad_link' => ['This link is invalid or has expired. Ask for a new one.', 'Ce lien n\'est plus valable. Demandes-en un nouveau.'],
        'check_inbox_title' => ['Check your inbox', 'Regarde ta boîte mail'],
        'check_inbox' => ['We sent a link to {email}. Click it to confirm your email and open your account. It works for 24 hours.', 'On a envoyé un lien à {email}. Clique dessus pour confirmer ton e-mail et ouvrir ton compte. Il est valable 24 heures.'],
        'err_fields' => ['Fill in every field.', 'Remplis tous les champs.'],
        'err_email' => ['This email address does not look right.', 'Cette adresse e-mail ne semble pas valide.'],
        'err_password' => ['The password needs at least 10 characters.', 'Le mot de passe doit faire au moins 10 caractères.'],
        'err_login' => ['Wrong email or password.', 'E-mail ou mot de passe incorrect.'],
        'err_limit' => ['Too many attempts. Wait 15 minutes and try again.', 'Trop de tentatives. Attends 15 minutes et réessaie.'],
        'err_unverified' => ['Confirm your email first. We just sent you a new link.', 'Confirme d\'abord ton e-mail. On vient de t\'envoyer un nouveau lien.'],
        'err_google' => ['Google sign-in did not work. Try again.', 'La connexion avec Google n\'a pas marché. Réessaie.'],
        'err_google_off' => ['Google sign-in is not set up yet.', 'La connexion avec Google n\'est pas encore configurée.'],
        'welcome' => ['Hello {name}', 'Bonjour {name}'],
        'account_intro' => ['This is your space. Your calendar and your sessions will appear here soon.', 'C\'est ton espace. Ton calendrier et tes sessions apparaîtront ici bientôt.'],
        'role' => ['Role', 'Rôle'],
        'role_admin' => ['Admin', 'Admin'],
        'role_member' => ['Member', 'Membre'],
        'member_since' => ['Member since', 'Membre depuis'],
        'signin_with' => ['Sign-in', 'Connexion'],
        'users' => ['Members', 'Membres'],
        'users_count' => ['{n} account(s)', '{n} compte(s)'],
        'verified' => ['Email confirmed', 'E-mail confirmé'],
        'last_login' => ['Last login', 'Dernière connexion'],
        'yes' => ['Yes', 'Oui'],
        'no' => ['No', 'Non'],
        'never' => ['Never', 'Jamais'],
        'admin_intro' => ['Everything that runs the site will live here: sessions, calendar, coaches. For now, the list of accounts.', 'Tout ce qui fait tourner le site viendra ici : sessions, calendrier, coachs. Pour l\'instant, la liste des comptes.'],
        'forbidden_title' => ['Admins only', 'Réservé à l\'admin'],
        'forbidden' => ['This page is for the site admin.', 'Cette page est réservée à l\'admin du site.'],
        'edit_name' => ['Change my name', 'Modifier mon nom'],
        'save' => ['Save', 'Enregistrer'],
        'name_saved' => ['Your name is saved.', 'Ton nom est enregistré.'],
        'requests' => ['Requests from the site', 'Demandes reçues par le site'],
        'no_requests' => ['No requests yet.', 'Aucune demande pour l\'instant.'],
        'req_custom' => ['Custom session', 'Session sur mesure'],
        'req_coach' => ['Coach', 'Coach'],
        'req_notify' => ['Notify me', 'Me prévenir'],
        'date' => ['Date', 'Date'],
        'type' => ['Type', 'Type'],
        'contact' => ['Contact', 'Contact'],
        'details' => ['Details', 'Détails'],
        'message' => ['Message', 'Message'],
        'status' => ['Status', 'Statut'],
        'st_new' => ['To contact', 'À contacter'],
        'st_contacted' => ['Contacted', 'Contacté'],
        'st_done' => ['Done', 'Traité'],
        'st_spam' => ['Spam', 'Spam'],
        'st_all' => ['All', 'Tout'],
        'back_site' => ['Back to the site', 'Retour au site'],
        'mail_verify_subject' => ['Confirm your email', 'Confirme ton e-mail'],
        'mail_verify_body' => ["Welcome to Pit Stop Sessions.\nClick the button to confirm your email and open your account.", "Bienvenue chez Pit Stop Sessions.\nClique sur le bouton pour confirmer ton e-mail et ouvrir ton compte."],
        'mail_verify_button' => ['Confirm my email', 'Confirmer mon e-mail'],
        'mail_reset_subject' => ['Choose a new password', 'Choisis un nouveau mot de passe'],
        'mail_reset_body' => ["You asked to reset your password.\nThe link works for one hour.", "Tu as demandé à réinitialiser ton mot de passe.\nLe lien est valable une heure."],
        'mail_reset_button' => ['Choose a new password', 'Choisir un nouveau mot de passe'],
        'mail_exists_subject' => ['You already have an account', 'Tu as déjà un compte'],
        'mail_exists_body' => ["Someone tried to create an account with this email, but you already have one.\nLog in, or reset your password if you forgot it.", "Quelqu'un a essayé de créer un compte avec cet e-mail, mais tu en as déjà un.\nConnecte-toi, ou réinitialise ton mot de passe si tu l'as oublié."],
        'mail_ignore' => ['If you did not ask for this, ignore this email.', 'Si tu n\'as rien demandé, ignore cet e-mail.'],
    ];
    $s = $T[$key][lang() === 'fr' ? 1 : 0] ?? $key;
    foreach ($vars as $k => $v) $s = str_replace('{' . $k . '}', (string)$v, $s);
    return $s;
}
