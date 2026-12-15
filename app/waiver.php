<?php
// Participation waiver: text, health questions, storage. Change WAIVER_VERSION whenever the text changes.

const WAIVER_VERSION = '2026-12-15';

function waiver_text(): array
{
    // Paragraphs shown above the form, in the visitor's language.
    $en = [
        'Pit Stop Sessions runs short sessions that can include physical activity (such as kickboxing drills, stretching and movement), breathing exercises, meditation and cold-water exposure. Some sessions are run by partner coaches.',
        'I take part of my own free will. I understand that these activities carry risks, including muscle strain, falls, bruises, dizziness or light-headedness during breathing exercises, and cold shock during cold exposure.',
        'Breathing exercises: I will never practise them in or near water, while driving, or anywhere fainting could be dangerous.',
        'I will tell the coach before the session about any health condition, injury or pregnancy, and I will stop at once and tell the coach if I feel pain, dizziness or discomfort. I follow the coach\'s instructions and work within my own limits.',
        'Sessions are coaching, not medical or psychological treatment. They do not replace advice from a doctor or therapist. If I have a medical condition, I have checked with my doctor that I can take part.',
        'To the extent the law allows, I release Pit Stop Sessions, its coaches and the venues from liability for injury, loss or damage arising from my participation, except where caused by their gross negligence or wilful misconduct.',
        'The information I give here is true. I will update it if my health changes.',
    ];
    $fr = [
        'Pit Stop Sessions propose des séances courtes qui peuvent inclure de l\'activité physique (exercices de kickboxing, étirements, mouvement), des exercices de respiration, de la méditation et l\'exposition à l\'eau froide. Certaines séances sont animées par des coachs partenaires.',
        'Je participe de mon plein gré. Je comprends que ces activités comportent des risques, notamment claquages, chutes, contusions, vertiges ou étourdissements pendant les exercices de respiration, et choc thermique pendant l\'exposition au froid.',
        'Exercices de respiration : je ne les pratiquerai jamais dans l\'eau ou près de l\'eau, en conduisant, ni dans un endroit où un malaise serait dangereux.',
        'Je signale au coach, avant la séance, tout problème de santé, blessure ou grossesse, et j\'arrête immédiatement en le prévenant si je ressens une douleur, un vertige ou un malaise. Je suis les consignes du coach et je respecte mes propres limites.',
        'Les séances sont du coaching, pas un traitement médical ou psychologique. Elles ne remplacent pas l\'avis d\'un médecin ou d\'un thérapeute. Si j\'ai un problème de santé, j\'ai vérifié avec mon médecin que je peux participer.',
        'Dans la mesure permise par la loi, je dégage Pit Stop Sessions, ses coachs et les lieux d\'accueil de toute responsabilité pour les blessures, pertes ou dommages liés à ma participation, sauf en cas de faute lourde ou intentionnelle de leur part.',
        'Les informations que je donne ici sont exactes. Je les mettrai à jour si ma santé change.',
    ];
    return lang() === 'fr' ? $fr : $en;
}

function waiver_conditions(): array
{
    return [
        'heart' => ['Heart condition or chest pain', 'Problème cardiaque ou douleur thoracique'],
        'bp' => ['High or low blood pressure', 'Hypertension ou hypotension'],
        'epilepsy' => ['Epilepsy, fainting or seizures', 'Épilepsie, évanouissements ou convulsions'],
        'breathing' => ['Asthma or breathing problems', 'Asthme ou problèmes respiratoires'],
        'pregnancy' => ['Pregnancy', 'Grossesse'],
        'injury' => ['Recent injury, surgery, or joint or back problems', 'Blessure ou opération récente, problèmes d\'articulations ou de dos'],
        'mental' => ['A mental health condition I am being treated for', 'Un trouble psychologique pour lequel je suis suivi'],
        'raynaud' => ['Raynaud\'s or poor circulation (for cold exposure)', 'Syndrome de Raynaud ou mauvaise circulation (pour le froid)'],
    ];
}

function latest_waiver(int $userId): ?array
{
    $w = q('SELECT * FROM waivers WHERE user_id = ? ORDER BY signed_at DESC, id DESC LIMIT 1', [$userId])->fetch();
    return $w ?: null;
}

function age_on(string $dob): ?int
{
    $d = DateTime::createFromFormat('!Y-m-d', $dob);
    if (!$d || $d->format('Y-m-d') !== $dob) return null;
    return (int)$d->diff(new DateTime('today'))->y;
}
