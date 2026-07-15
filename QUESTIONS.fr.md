# Questions ouvertes

Les réponses à ces questions préciseront les besoins avant que nous concevions le schéma (de base de données) et planifiions le développement. Regroupées par thème ; les plus importantes sont marquées ⭐. Les points traités sont marqués **✅** en ligne, avec la date.

---

## A. Rôles & attribution des champs (⭐ à plus fort impact)

Le livret montre *ce qui* est rempli mais pas toujours *par qui*. Mon interprétation figure dans [REQUIREMENTS.md §3](REQUIREMENTS.md) ; merci de confirmer ou corriger :

1. ⭐ **Identité/couverture (S0)** — qui saisit le nom de l'apprenant, l'entreprise, le tuteur, le contrat : l'**Administration** à la création, ou l'apprenant ?
   - ✅ **Réponse (14/07/2026) : l'Administration** saisit l'identité et associe les 4 comptes lors de la création du livret.
2. ⭐ **Activités en entreprise (S4)** — est-ce l'**apprenant** qui décrit les activités réalisées et le **tuteur** se contente de commenter/signer, ou est-ce le **tuteur** qui rédige tout ?
   - ✅ **Réponse (14/07/2026) : les deux co-éditent** les lignes d'activités (apprenant + tuteur) ; le **tuteur** commente et signe.
3. **Dates du relevé de compétences CCP (S3a)** — renseignées par le **formateur** (dates d'évaluation au centre) ? Ou conjointement ?
   - ✅ **Réponse (14/07/2026) : le formateur** enregistre les dates/notes d'évaluation.
4. **Entretiens-bilan (S7)** — qui rédige le texte du « bilan » et du « plan d'actions » (le formateur ? conjointement pendant l'entretien ?) ? Les trois signent ensuite — est-ce correct ?
   - ✅ **Réponse (14/07/2026) : le formateur rédige** le texte ; **le tuteur + le formateur + l'apprenant signent tous.**
5. **L'Administration peut-elle modifier/passer outre n'importe quelle section**, ou se limite-t-elle strictement à la gestion (comptes, affectations, export) avec un accès en lecture seule au contenu ?
   - ✅ **Réponse (14/07/2026) : gérer + modifier n'importe quelle section** — l'administrateur peut remplir/corriger n'importe quel champ en plus de la gestion.
6. L'association est-elle d'**un tuteur + un formateur par livret**, ou peut-il y en avoir plusieurs du même type sur un même livret ?
   - ✅ **Réponse (14/07/2026) : un tuteur + un formateur** par livret (plus l'apprenant et l'administrateur).

## B. Signatures & validation (⭐)

7. ⭐ Le livret papier est rempli de **signatures**. En ligne, une **validation électronique horodatée** (enregistre nom + rôle + date, verrouille le bloc) suffit-elle, ou faut-il une **signature électronique manuscrite/dessinée** (pavé de signature) — ou une signature électronique qualifiée au sens légal ?
   - ✅ **Réponse (14/07/2026) : validation horodatée** — une action « Valider » enregistre nom + rôle + date et verrouille le bloc. Pas de signature électronique dessinée/qualifiée.
8. Une fois une section **validée/signée**, doit-elle être **verrouillée** (lecture seule) tant qu'un administrateur ne la rouvre pas ?
   - ✅ **Réponse (14/07/2026) : verrouillée** (lecture seule) après validation ; **seul un administrateur peut la rouvrir.**
9. Avez-vous besoin d'une **piste d'audit** (qui a modifié quoi, et quand) ?
   - ✅ **Réponse (14/07/2026) : historique complet des modifications** — journaliser chaque changement de champ (qui, ancienne→nouvelle valeur, quand). Implique une table d'historique/d'audit dédiée.

## C. Langue & localisation (⭐)

10. ⭐ La langue de l'interface : **français uniquement** (les utilisateurs finaux sont français) ? La source est en français ; merci de confirmer que nous construisons l'interface en français. (Les documents de travail restent en anglais, par commodité de notre côté.)
    - ✅ **Réponse (14/07/2026) : français uniquement.** Interface, libellés et textes d'aide, tout en français.
11. Le contenu stocké (libellés, textes statiques) doit-il être en **français codé en dur**, ou passer par une légère couche de traduction pour d'éventuelles langues futures ?
    - ✅ **Réponse (14/07/2026) : structure prête pour l'i18n** — un fichier central de chaînes françaises indexées par clé ; français uniquement pour l'instant, mais extensible à une autre langue plus tard avec un minimum de reprises.

## D. Hébergement & déploiement (⭐)

12. ⭐ **Hébergement de production :** le développement se fait sur **XAMPP en local** (PHP 8.2 + MySQL). Pour la mise en production, disposez-vous déjà d'un hébergement **PHP 8.2 + MySQL**, ou est-ce encore à organiser ? Une préférence (hébergement mutualisé, VPS, sous-domaine du domaine de l'école) ?
    - ✅ **Réponse (14/07/2026) : pas encore décidé** — développer de façon **indépendante de l'hébergement** (PHP 8.2 + MySQL + `.env`) ; le choix de l'hébergeur se fera plus tard.
13. L'application doit-elle simplement être accessible via un **lien depuis le site web existant de l'école** (un simple lien sortant, sans intégration) ? (Supposé oui.)
    - ✅ **Valeur par défaut supposée (14/07/2026) :** Oui — simple lien sortant, sans intégration. (Signalez si ce n'est pas le cas.)
14. **Version de PHP et extensions** requises disponibles sur l'hébergement cible (PHP 8.2, PDO/MySQLi, mbstring, etc.) ?
    - ✅ **Valeur par défaut supposée (14/07/2026) :** l'hébergement cible fournit **PHP 8.2 + PDO/MySQLi + mbstring + GD** (GD/DomPDF pour l'export PDF) ; à confirmer au moment du choix de l'hébergeur.

## E. Export PDF

15. Le PDF doit-il **reproduire fidèlement la mise en page du livret original** (page par page), ou un rendu numérique épuré est-il acceptable ?
    - ✅ **Réponse (14/07/2026) :** **identité visuelle** fidèle (charte de couleurs ICF + polices) mais une interface moderne en **TailwindCSS** avec de petits composants — pas de reproduction stricte page par page. S'applique à la fois à l'interface de l'application et au PDF exporté.
16. L'export PDF est-il **réservé à l'administrateur**, ou chaque rôle peut-il exporter son propre livret ? Export **uniquement une fois terminé**, ou à tout moment (filigrane brouillon) ?
    - ✅ **Réponse (14/07/2026) : administrateur uniquement.** Filigrane « BROUILLON » tant que le livret n'est pas terminé ; PDF épuré une fois finalisé.
17. Les signatures/validations doivent-elles apparaître dans le PDF (nom + date + « validé le … ») ?
    - ✅ **Réponse (14/07/2026) : oui** — « Validé par [Nom] ([rôle]) le [date] » à chaque emplacement de signature.

## F. Cycle de vie du livret & données

18. Par quels **statuts** passe un livret (p. ex. Brouillon → En cours → Terminé → Archivé) ? Un verrouillage à l'étape « Terminé » ?
    - ✅ **Réponse (14/07/2026) : Brouillon → En cours → Terminé → Archivé.** « Terminé » verrouille l'édition (sauf administrateur) ; « Archivé » masque le livret des listes actives mais il reste consultable/exportable.
19. **Promotions :** comment identifiez-vous une année/un groupe (libellé, dates de début/fin) ? Les promotions passées doivent-elles être **archivées** tout en restant consultables/exportables ?
    - ✅ **Réponse (14/07/2026) :** promotion = **libellé + année + dates de début/fin** (p. ex. « MEM 2026 ») ; promotions passées **archivées** mais consultables/exportables.
20. **Conservation des données (RGPD) :** combien de temps les livrets sont-ils conservés après la fin de la formation, et quelle est la politique de suppression/anonymisation ?
    - ✅ **Réponse (14/07/2026) : suppression pilotée par l'administrateur** — conservation/archivage pour une durée indéterminée ; l'administrateur supprime/anonymise manuellement. Politique formelle de conservation à documenter ultérieurement.
21. Les apprenants/tuteurs ont-ils besoin d'une **réinitialisation du mot de passe en autonomie par e-mail**, ou est-ce l'administration qui réinitialise les mots de passe ?
    - ✅ **Réponse (14/07/2026) : réinitialisation en autonomie par e-mail** (lien « mot de passe oublié »). L'administrateur peut aussi réinitialiser sur demande.

## G. Structure propre aux CCP (pour confirmer le modèle)

22. Confirmez que le **document de cadrage de la problématique n'existe que pour le CCP 1 et le CCP 3** (le CCP 2 est évalué par l'épreuve pratique — mise en situation professionnelle), comme l'indique le livret.
    - ✅ **Réponse (14/07/2026) : confirmé — CCP 1 & 3 uniquement.**
23. La **grille des aptitudes et comportements (S2)** et les **entretiens-bilan (S7)** comportent chacun 3 moments (début/en cours/fin). S'agit-il de **trois entrées fixes**, ou l'application doit-elle permettre d'en ajouter davantage ?
    - ✅ **Réponse (14/07/2026) : trois fixes** (début / en cours / fin).
24. **% acquisition (S3b)** — nombre libre de 0 à 100 saisi par le formateur, ou choisi parmi des paliers prédéfinis ?
    - ✅ **Réponse (14/07/2026) : nombre libre de 0 à 100**, saisi par le formateur.

## H. Notifications & flux de travail (souhaitable)

25. Souhaitez-vous des **notifications par e-mail** (p. ex. « votre apprenant a soumis un dossier ; merci de valider ») ou des rappels pour les sections en attente ? Ou une notification uniquement dans l'application suffit-elle pour la v1 ?
    - ✅ **Réponse (14/07/2026) : uniquement dans l'application pour la v1** (les éléments en attente sont affichés à la connexion) ; l'e-mail pourra venir plus tard.
26. Besoin d'un **tableau de bord** par rôle indiquant ce qui est en attente/en retard ?
    - ✅ **Réponse (14/07/2026) : oui** — un tableau de bord par rôle listant le(s) livret(s) de l'utilisateur et les actions en attente.

## I. Divers

27. Le `README.md` faisait référence à un `DISCUSSION.md` inexistant ; **déjà mis à jour** pour pointer vers `REQUIREMENTS.md` / `SUMMARY.md` / `QUESTIONS.md`. Signalez si vous préférez d'autres noms.
28. Des contraintes d'**identité visuelle** au-delà du livret ? (La palette bleu marine/bleu pâle + le logo ICF sont consignés dans [REQUIREMENTS.md Annexe E](REQUIREMENTS.md) — confirmez ou fournissez les couleurs/logos officiels de la marque.)
    - ✅ **Réponse (14/07/2026) : dériver du livret** (logo + palette bleu marine/bleu + polices) pour l'instant ; les éléments officiels pourront être substitués plus tard.
29. Existe-t-il un **jeu de données existant** (apprenants/tuteurs actuels) à importer pour la première promotion, ou partons-nous de zéro ?
    - ✅ **Réponse (14/07/2026) : partir de zéro** — l'administrateur crée les comptes/livrets dans l'application (import en masse non nécessaire pour la v1).

## J. Contenu d'aide intégré (⭐ — d'après votre dernière note)

Vous avez demandé d'*« ajouter des informations des documents à l'intérieur des pages, en guise d'aide pour les utilisateurs ».* L'[Annexe C de REQUIREMENTS.md](REQUIREMENTS.md) indique quel contenu du livret va où. Pour finaliser :

30. ⭐ **Format de l'aide :** **infobulles/icônes (i)** en ligne, un **encadré dépliable** en haut de chaque formulaire, un **panneau latéral** permanent, et/ou une **page « Guide »** dédiée ? (Un mélange est possible.)
    - ✅ **Réponse (14/07/2026) : infobulles à icône (i)** — de petites icônes (i) à côté des champs/sections qui révèlent les consignes du livret au survol/toucher.
31. Les **pages de référence statiques** (objectifs, « mode d'emploi », vue synoptique, déroulement de l'épreuve) doivent-elles être reproduites **mot pour mot** dans une section *Guide/Référence* navigable, en plus des extraits contextuels ?
    - ✅ **Réponse (14/07/2026) : oui** — ajouter une **page Guide** navigable en plus des infobulles à icône (i).
32. L'aide est-elle identique pour tous les rôles, ou **spécifique au rôle** (p. ex. l'apprenant voit « comment rédiger la problématique », le tuteur voit « comment évaluer ») ?
    - ✅ **Réponse (14/07/2026) : spécifique au rôle là où c'est utile** (texte partagé ailleurs).
33. Un **texte d'aide supplémentaire** souhaité qui ne figure pas dans le livret (FAQ, « qui remplit quoi », contact/assistance) ?
    - ✅ **Réponse (14/07/2026) : oui** — un guide des rôles **« Qui remplit quoi »**, une ligne **Contact/assistance**, et une page **FAQ**.

## K. Corrections du document source à confirmer (⭐)

Constatées lors de la vérification par rapport au PDF (détails dans [REQUIREMENTS.md Annexe D](REQUIREMENTS.md)). Merci de confirmer que nous devons utiliser les valeurs **corrigées** dans l'application :

34. ⭐ **Titre :** normaliser sur **« Manager d'Établissement Marchand (MEM) »** et n'utiliser **« REM »** que comme nom du référentiel ? (La dernière page indique « Responsable… (REM) ».)
    - ✅ **Réponse (14/07/2026) :** à corriger — sous réserve de votre validation de la liste (voir n° 37).
35. **L'intitulé de l'évaluation CCP 2** affiche actuellement le mauvais titre d'activité — utiliser le bon *« Développer la dynamique commerciale de son périmètre… »* ?
    - ✅ **Réponse (14/07/2026) :** à corriger — sous réserve de votre validation de la liste (voir n° 37).
36. **Activités transversales** — la section relève du formateur mais la ligne de signature indique « tuteur » ; utiliser le **formateur** à la fois pour le commentaire et pour la signature ?
    - ✅ **Réponse (14/07/2026) :** à corriger — sous réserve de votre validation de la liste (voir n° 37).
37. De manière générale : l'application doit-elle **corriger silencieusement** ces coquilles du document source, ou reproduire le livret **tel quel** (p. ex. pour rester cohérent avec un document officiel attendu par le jury) ?
    - ✅ **Réponse (14/07/2026) : corriger, mais lister chaque correction pour validation.** Liste proposée dans le chat et dans [REQUIREMENTS.md Annexe D](REQUIREMENTS.md) ; à appliquer une fois validée.

## L. Lancement du MVP (répondu le 14/07/2026)

38. ⭐ **Périmètre du MVP** — la première tranche de bout en bout ?
    - ✅ **Réponse : tranche verticale mince** — connexion + création d'un livret par l'administrateur + 2–3 formulaires de section représentatifs (identité, grille des aptitudes et comportements, une évaluation CCP) avec enregistrement + vue restreinte selon le rôle. Valide l'architecture. Reporte le PDF, l'audit, l'aide/le Guide, les promotions.
39. ⭐ **Identifiants initiaux** — comment les utilisateurs obtiennent-ils leur première connexion ?
    - ✅ **Réponse : invitation par e-mail + lien de définition du mot de passe** — l'administrateur crée le compte ; l'utilisateur définit lui-même son mot de passe via un lien envoyé par e-mail (même mécanisme de jeton que la réinitialisation « mot de passe oublié »).
40. **Téléversement de fichiers** — stocker le dossier/le diaporama/les fichiers justificatifs dans l'application ?
    - ✅ **Réponse : pas de téléversement de fichiers** — uniquement des champs structurés ; le dossier complet et les diapositives restent hors de l'application. (Reporté ; pourra être ajouté plus tard.)
