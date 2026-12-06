$ErrorActionPreference = "Continue"
$repo = "Overn-clo/Atelier-TMA-Cin-tech-legacy"

Write-Host "Creation des labels..."
$labels = @(
  @("type:corrective","d73a4a"), @("type:perfective","0e8a16"), @("type:preventive","1d76db"),
  @("severite:critique","b60205"), @("severite:majeure","e99695"), @("severite:mineure","fef2c0"),
  @("priorite:P1","b60205"), @("priorite:P2","fbca04"), @("priorite:P3","c2e0c6")
)
foreach ($l in $labels) { gh label create $l[0] --color $l[1] --force -R $repo | Out-Null }

Write-Host "Creation des jalons (lots SemVer)..."
gh api "repos/$repo/milestones" -f title="v1.0.1" -f description="Lot correctif / preventif (patch)" | Out-Null
gh api "repos/$repo/milestones" -f title="v1.1.0" -f description="Lot evolution Watchlist (minor)" | Out-Null

$tickets = @(
  @{ t="Suppression d'un film accessible sans authentification";
     l="type:corrective,severite:critique,priorite:P1"; m="v1.0.1";
     b="La route POST /{id} (app_movie_delete) n'a aucun controle d'acces : n'importe qui peut supprimer un film.`n`nType ISO 14764 : Corrective`nSeverite : Critique`nPriorite : P1`nLot SemVer : v1.0.1`n`nCriteres d'acceptation :`n- Route deplacee en /catalogue/{id}/delete, POST uniquement`n- #[IsGranted('ROLE_ADMIN')] + verification CSRF`n- GET sur l'URL = HTTP 405, ROLE_USER = HTTP 403" },
  @{ t="Administration des categories sans controle ROLE_ADMIN";
     l="type:corrective,severite:critique,priorite:P1"; m="v1.0.1";
     b="CategoryController (index, new, show, edit) est accessible a tout visiteur.`n`nType ISO 14764 : Corrective`nSeverite : Critique`nPriorite : P1`nLot SemVer : v1.0.1`n`nCriteres d'acceptation :`n- #[IsGranted('ROLE_ADMIN')] sur le controleur`n- Anonyme redirige vers /login, ROLE_USER = HTTP 403`n- Tests PHPUnit associes" },
  @{ t="Aucune contrainte de validation #[Assert] sur Movie et Category";
     l="type:corrective,severite:majeure,priorite:P2"; m="v1.0.1";
     b="Les entites acceptent des valeurs vides ou incoherentes (titre vide, note hors bornes).`n`nType ISO 14764 : Corrective`nSeverite : Majeure`nPriorite : P2`nLot SemVer : v1.0.1`n`nCriteres d'acceptation :`n- NotBlank/Length sur title et name, Range(0,5) sur rate`n- Formulaires affichent les erreurs" },
  @{ t="Liste deroulante de categorie affiche l'identifiant au lieu du nom";
     l="type:corrective,severite:mineure,priorite:P3"; m="v1.0.1";
     b="MovieType utilise choice_label => 'id'.`n`nType ISO 14764 : Corrective`nSeverite : Mineure`nPriorite : P3`nLot SemVer : v1.0.1`n`nCriteres d'acceptation :`n- choice_label => 'name'" },
  @{ t="Recherche du catalogue filtree en PHP au lieu d'un QueryBuilder";
     l="type:perfective,severite:mineure,priorite:P3"; m="v1.0.1";
     b="MovieController::index charge tous les films puis filtre avec array_filter.`n`nType ISO 14764 : Perfective`nSeverite : Mineure`nPriorite : P3`nLot SemVer : v1.0.1`n`nCriteres d'acceptation :`n- Methode search() dans MovieRepository (QueryBuilder, parametre lie)`n- Plus d'array_filter dans le controleur" },
  @{ t="Module Legacy sans tests unitaires";
     l="type:preventive,severite:majeure,priorite:P2"; m="v1.0.1";
     b="LegacyBoxOfficeService (badge, moyenne, prix) n'est pas teste : une regression passerait inapercue.`n`nType ISO 14764 : Preventive`nSeverite : Majeure`nPriorite : P2`nLot SemVer : v1.0.1`n`nCriteres d'acceptation :`n- Tests aux bornes (17/18/64/65 ans, cumul membre, null, liste vide)`n- Suite verte" },
  @{ t="Eviter les requetes N+1 dans le catalogue et le rapport Legacy";
     l="type:preventive,severite:majeure,priorite:P2"; m="v1.0.1";
     b="Verifier que l'affichage des films charge les categories en une seule requete (jointure).`n`nType ISO 14764 : Preventive`nSeverite : Majeure`nPriorite : P2`nLot SemVer : v1.0.1`n`nCriteres d'acceptation :`n- findAllWithCategory / search utilisent join + addSelect`n- Verifie dans le profiler Symfony (nombre de requetes)" },
  @{ t="Audit des dependances (composer audit) non realise";
     l="type:preventive,severite:majeure,priorite:P2"; m="v1.0.1";
     b="Aucune verification des vulnerabilites connues des dependances.`n`nType ISO 14764 : Preventive`nSeverite : Majeure`nPriorite : P2`nLot SemVer : v1.0.1`n`nCriteres d'acceptation :`n- composer audit execute, sortie reelle jointe au dossier`n- Failles corrigees ou justifiees" },
  @{ t="Verifications OWASP : XSS, suppression en GET (405), acces interdit (403)";
     l="type:preventive,severite:majeure,priorite:P2"; m="v1.0.1";
     b="Verifier et documenter les protections de base.`n`nType ISO 14764 : Preventive`nSeverite : Majeure`nPriorite : P2`nLot SemVer : v1.0.1`n`nCriteres d'acceptation :`n- <script> saisi dans un champ affiche brut sans pop-up`n- GET sur une URL de suppression = 405`n- ROLE_USER sur route admin = 403" },
  @{ t="README incomplet : installation, migrations, tests";
     l="type:perfective,severite:mineure,priorite:P2"; m="v1.0.1";
     b="Le depot est clone et installe uniquement avec le README.`n`nType ISO 14764 : Perfective`nSeverite : Mineure`nPriorite : P2`nLot SemVer : v1.0.1`n`nCriteres d'acceptation :`n- Etapes : composer install, .env.local, base, migrations, fixtures, lancement, tests`n- Teste sur un clone vierge" },
  @{ t="Avis (Review) des utilisateurs sur les films (TP2 seance 4)";
     l="type:perfective,severite:majeure,priorite:P2"; m="v1.0.1";
     b="Permettre a un utilisateur connecte de laisser un avis sur un film.`n`nType ISO 14764 : Perfective`nSeverite : Majeure`nPriorite : P2`nLot SemVer : v1.0.1`n`nCriteres d'acceptation :`n- Entite Review liee a Movie et User, migration`n- Un utilisateur ne modifie que ses propres avis" },
  @{ t="Evolution v1.1.0 : Watchlist (liste de films a voir par utilisateur)";
     l="type:perfective,severite:majeure,priorite:P1"; m="v1.1.0";
     b="Chaque utilisateur suit ses films : statut, progression, note personnelle.`n`nType ISO 14764 : Perfective`nSeverite : Majeure`nPriorite : P1`nLot SemVer : v1.1.0`n`nCriteres d'acceptation :`n- Entite WatchlistItem (User, Movie) + migration`n- CRUD complet : FormType + #[Assert], QueryBuilder, suppression POST + CSRF`n- Logique metier : statut automatique selon la progression, taux de completion`n- Anti-IDOR (403) et au moins 3 tests PHPUnit" }
)

$i = 0
foreach ($t in $tickets) {
  $i++
  Write-Host ("Ticket {0}/12 : {1}" -f $i, $t.t)
  gh issue create -R $repo --title $t.t --body $t.b --label $t.l --milestone $t.m
}
Write-Host "Termine. Notez les numeros #XX pour vos 'Closes #XX'."
