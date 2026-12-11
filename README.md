# cashboard 
Cashboard est une application de gestion du budget personnel et partagé. 
Elle permet de suivre le solde de ses comptes, de comprendre d’où vient l’argent et à quoi il sert, et de gérer des dépenses communes en famille ou entre amis.
Dans un premier temps, c'est le MVP qui sera conçu. 

## Stack
- Symfony
- Next
- Postgres
- Docker

## Tester l’API avec Bruno

Dans Bruno Desktop, sélectionnez **Open Collection** et ouvrez le dossier
[`docs/api_testing/Cashboard`](docs/api_testing/Cashboard). Choisissez
l’environnement **Local** et renseignez `email` et `password` dans les variables
secrètes. Ajustez `base_url` si votre serveur Symfony utilise une autre adresse.

Exécutez **Register** si le compte n’existe pas, puis **Login**, **Me**, **Refresh**
et **Logout**. Bruno conserve le JWT en mémoire pour **Me** et envoie le cookie de
renouvellement à **Refresh** et **Logout**. Utilisez la même adresse pour toute la
séquence.

## Contexte
- Ressource : une source d'argent de l'utilisateur, par exemple un compte bancaire ou des espèces

## Fonctionalités du MVP
- Inscription
- Connexion
- Consultation du profil
- Modification du profil
- Suppression du compte
- Création de ressource
- Suppression de ressource
- Consultation du solde courant
- Saisi des revenus
- Saisie des virements
- Saisie des dépenses
- Consultation de l'historique
- Gestion des catégories utilisateur et des catégories de chaque ressource
- Consultation des totaux sur une période choisie
- Renommer (catégorie ou ressource)
- Supprimer (catégorie ou ressource)
- Modifier le montant d'une opération
- Archiver une ressource
- Restaurer une ressource
- Quitter une ressource
- Transférer une ressource partagée
- Inviter des personnes sur une ressource
- Retirer l'accès d'une ressource à un participant

## Règles métier
- À la connexion, l’application délivre un JWT d’accès et un refresh_token pour renouveler les jetons. L’utilisateur confirme son adresse e-mail pour consulter et accepter les invitations reçues.

- L’utilisateur peut modifier son nom affiché et supprimer son compte. La suppression met fin à l’accès au compte. Les opérations restent dans l’historique des ressources partagées sous le nom « Utilisateur supprimé ». Les ressources partagées dont il est encore propriétaire sont automatiquement archivées. Les participants conservent l’accès à l’historique. Les ressources déjà transférées restent utilisables sous la responsabilité de leur nouveau propriétaire.

- L’utilisateur peut ajouter des comptes bancaires, des espèces et d’autres ressources, et consulter leur solde courant.

- L’utilisateur peut saisir manuellement des revenus, des dépenses et des virements, puis consulter l’historique. Seul l’auteur peut modifier ou supprimer une opération, à condition d’avoir encore accès à toutes les ressources concernées. Cette règle s’applique également au propriétaire d’une ressource partagée. Un virement débite la ressource source et crédite la ressource destinataire.

- L’utilisateur gère ses catégories de revenus et de dépenses. À la création d’une ressource, il choisit les catégories utilisateur à copier. Chaque ressource, personnelle ou partagée, a ses propres catégories. Les rapports personnels couvrent les ressources personnelles actives et archivées. Les virements sont comptabilisés séparément.

- Le propriétaire d’une ressource peut renommer ou supprimer ses catégories. Le nouveau nom apparaît dans l’historique de cette ressource. Après suppression, les opérations conservent leurs montants et s’affichent sous « Sans catégorie ». La catégorie utilisateur d’origine et les catégories des autres ressources sont conservées. Renommer ou supprimer une catégorie utilisateur préserve les catégories déjà copiées. À la création d’un revenu ou d’une dépense, une catégorie de la ressource concernée est obligatoire. Après sa suppression, l’utilisateur peut modifier le montant sans catégorie ou en attribuer une autre de cette ressource.

- Le propriétaire peut supprimer une ressource sans opération. Toute opération liée, y compris un virement, empêche sa suppression.

- Le propriétaire peut archiver et restaurer une ressource. Un filtre donne accès aux archives. Le propriétaire et les participants consultent l’historique selon les règles habituelles. La création, la modification et la suppression d’opérations sont bloquées dès qu’une ressource concernée est archivée. L’archivage révoque toutes les invitations ouvertes. L’historique et les rapports restent consultables et un participant peut quitter la ressource. Avant de supprimer son compte, un propriétaire peut transférer une ressource partagée active à un participant actuel.

- L’utilisateur demande un lien à usage unique par e-mail et définit un nouveau mot de passe. Les anciens jetons de renouvellement sont révoqués après la modification.

- Toute ressource est créée avec un solde de 0. Le solde d’une ressource personnelle ou partagée peut être négatif. Les soldes courants et les totaux des synthèses personnelles sont mis en cache. Après la création, la modification ou la suppression d’une opération, les entrées concernées sont retirées du cache. Les montants sont recalculés à partir des opérations à la requête suivante. La synthèse personnelle couvre uniquement les ressources personnelles actives.

- L’utilisateur peut créer plusieurs ressources partagées et inviter des personnes différentes dans chacune. Après avoir accepté l’invitation, un participant voit l’historique et les totaux, ajoute des opérations et enregistre des virements de ses ressources personnelles vers la ressource partagée. Le propriétaire gère les invitations et peut retirer l’accès d’un participant. Un participant peut quitter la ressource. Ses opérations sont conservées. Un ancien virement depuis un compte personnel reste visible dans son historique personnel. Sa modification ou sa suppression exige un accès actif à la ressource partagée.


