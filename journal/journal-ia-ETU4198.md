# Journal IA : ETU<numéro>

> Copiez ce fichier dans `journal/` sous le nom `journal-ia-ETU<numéro>.md`.
> L'IA est autorisée **à condition d'être déclarée ici**. Un usage non déclaré est sanctionné par une note négative.
> Aucun usage d'IA ? Écrivez « Aucun usage d'IA » dans la section ci-dessous et gardez le fichier.

- **Nom et prénom** : VONISAMISON Bryan
- **Numéro d'étudiant** : ETU4198

## Usages de l'IA

Une ligne par demande.

| N° | Date | Outil | Demande (résumé) | Réponse : gardée, modifiée ou rejetée (pourquoi) | Vérification faite | Hash du commit |
|---|---|---|---|---|---|---|
| 1 | 18/12/2026 | Claude Sonnet 5.5 | Message 1 | gardée | | |
| 2 | 18/12/2026 | Claude Sonnet 5.5 | Message 2 | gardée | | |
| 3 | 18/12/2026 | Claude Sonnet 5.5 | Message 3 | gardée | | |
| 4 | 18/12/2026 | Claude Sonnet 5.5 | Message 4 | gardée | | |


## Échanges détaillés

### Message 1

**Prompt**

> Voici mon formulaire [Contenu du formulaire], je voudrais créer une fonction `saisie_r1` qui [contenu de R1].

**Réponse de Claude**

```php
/**
 * R1 · Saisies correctes.
 *
 * @param array<string, mixed> $saisie valeurs brutes du formulaire
 * @return string[] messages d'erreur (vide si tout est valide)
 */
function saisie_r1(PDO $pdo, array $saisie): array
{
    $erreurs = [];

    // 1. Nom du client : 1 à 40 caractères après trim
    $client = trim((string) ($saisie['client'] ?? ''));
    $longueur = mb_strlen($client);
    if ($longueur < 1 || $longueur > 40) {
        $erreurs[] = 'Le nom du client doit contenir de 1 à 40 caractères.';
    }

    // 2. Couverts : entier de 1 à 50 (refuse 0, 51, "abc", "12,5")
    $couverts = trim((string) ($saisie['couverts'] ?? ''));
    if (!preg_match('/^[0-9]+$/', $couverts) || (int) $couverts < 1 || (int) $couverts > 50) {
        $erreurs[] = 'Le nombre de couverts par jour doit être un entier de 1 à 50.';
    }

    // 3. Menu : doit exister dans la table menus
    $menu = (string) ($saisie['menu'] ?? '');
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
    $stmt->execute(['code' => $menu]);
    if ((int) $stmt->fetchColumn() === 0) {
        $erreurs[] = "Ce menu n'existe pas.";
    }

    return $erreurs;
}
```

### Message 2

**Prompt**

> Maintenant, je voudrais saisie_R2 : [Contenu de R2]

**Réponse de Claude**

```php
function analyser_date(string $texte): ?DateTimeImmutable
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $texte)) {
        return null;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $texte, new DateTimeZone('UTC'));

    if ($date === false || $date->format('Y-m-d') !== $texte) {
        return null;
    }

    return $date;
}

function saisie_r2(array $saisie): array
{
    $erreurs = [];

    $texteDebut = trim((string) ($saisie['date_debut'] ?? ''));
    $texteFin = trim((string) ($saisie['date_fin'] ?? ''));

    $debut = analyser_date($texteDebut);
    $fin = analyser_date($texteFin);

    if ($debut === null) {
        $erreurs[] = 'Le premier jour doit être une date valide au format AAAA-MM-JJ.';
    }
    if ($fin === null) {
        $erreurs[] = 'Le dernier jour doit être une date valide au format AAAA-MM-JJ.';
    }
    if ($debut === null || $fin === null) {
        return $erreurs;
    }

    // Comparaison en texte (les deux dates sont validées, donc au format strict)
    if ($texteFin < $texteDebut) {
        return ['Le dernier jour ne peut pas être avant le premier jour.'];
    }

    // Dernier jour autorisé = début + 4 jours (5 jours, bornes comprises)
    $limite = $debut->modify('+4 days')->format('Y-m-d');
    if ($texteFin > $limite) {
        $erreurs[] = 'La réservation ne peut pas dépasser 5 jours.';
    }

    return $erreurs;
}
```

### Message 3

**Prompt**

> [Contenu de R3]

**Réponse de Claude**

```php
/**
 * R3 · Délai de préparation : le premier jour doit tomber
 * au moins 2 jours après la date du jour.
 *
 * @param array<string, mixed> $saisie valeurs brutes du formulaire
 * @return string[] messages d'erreur (vide si tout est valide)
 */
function saisie_r3(array $saisie): array
{
    $texteJour = trim((string) ($saisie['date_jour'] ?? ''));
    $texteDebut = trim((string) ($saisie['date_debut'] ?? ''));

    $jour = analyser_date($texteJour);
    if ($jour === null) {
        return ['La date du jour doit être une date valide au format AAAA-MM-JJ.'];
    }

    // Si le premier jour est invalide, R2 le signale déjà : inutile de le répéter ici
    if (analyser_date($texteDebut) === null) {
        return [];
    }

    // Premier jour autorisé = date du jour + 2 jours
    $minimum = $jour->modify('+2 days')->format('Y-m-d');

    if ($texteDebut < $minimum) {
        return ["Le premier jour doit être au moins 2 jours après la date du jour (au plus tôt le $minimum)."];
    }

    return [];
}
```

## Bilan personnel

- Une réponse de l'IA que j'ai trouvée fausse ou incomplète, et comment je l'ai vu :
- Une partie de mon code que je sais expliquer sans l'aide de l'IA :
