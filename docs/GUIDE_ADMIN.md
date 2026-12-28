# Guide d'utilisation du back-office — Mecano

Ce guide explique comment utiliser l'espace d'administration au quotidien, sans compétence technique.

---

## 1. Connexion et sécurité du compte

1. Ouvrez l'adresse du back-office communiquée par l'administrateur technique (par défaut `https://<VOTRE_DOMAINE>/admin`).
2. Saisissez votre adresse e-mail et votre mot de passe, puis cliquez sur **Se connecter**.
3. Après plusieurs tentatives incorrectes, la connexion est temporairement bloquée par sécurité.
4. En cas d'inactivité prolongée (30 minutes par défaut), votre session expire automatiquement : il suffit de vous reconnecter.
5. **Mot de passe oublié** : utilisez le lien *Mot de passe oublié* sur la page de connexion pour recevoir un lien par e-mail, ou demandez au **Super administrateur** de générer un mot de passe temporaire.
6. Pour quitter, cliquez sur votre nom en haut à droite puis sur **Se déconnecter**.

---

## 2. Les deux rôles

| Action | Administrateur | Super administrateur |
|---|:---:|:---:|
| Consulter le tableau de bord et les statistiques | Oui | Oui |
| Créer, modifier, publier, dupliquer et archiver des véhicules | Oui | Oui |
| Gérer les photos et promotions des véhicules | Oui | Oui |
| Traiter les demandes clients et exporter en CSV | Oui | Oui |
| Consulter les clics WhatsApp et le journal d'activité | Oui | Oui |
| Créer / modifier / désactiver des utilisateurs | Non | **Oui** |
| Modifier les paramètres du site (WhatsApp, nom, coordonnées) | Non | **Oui** |

---

## 3. Tableau de bord et statistiques

![Tableau de bord administrateur](images/admin-dashboard-desktop.png)

- Choisissez la période d'analyse en haut de page : **7 jours**, **30 jours** ou **90 jours**.
- Vous y suivez les **vues des fiches**, les **clics WhatsApp**, les **demandes reçues** et le **taux de conversion vues → clics**, ainsi que les graphiques d'évolution et le classement des annonces les plus consultées.
- **Précision importante sur WhatsApp :** le site compte uniquement les **clics** sur le bouton WhatsApp (en évitant de compter deux fois la même personne sur 30 minutes). Un clic indique un intérêt, **pas un message envoyé**, et le back-office ne lit jamais vos conversations WhatsApp.

---

## 4. Gérer les véhicules

![Gestion des véhicules](images/admin-vehicles-desktop.png)

### Ajouter un véhicule
1. Ouvrez **Véhicules** dans le menu latéral puis cliquez sur **Ajouter un véhicule**.
2. Renseignez les informations principales : marque, modèle, version, année, kilométrage, prix en **FCFA**, carburant, transmission, état, description et localisation.
3. Les champs **Titre SEO** et **Description SEO** sont optionnels : s'ils restent vides, le site les génère automatiquement.
4. Enregistrez : l'annonce est créée en **Brouillon** (invisible du public tant qu'elle n'est pas publiée).

### Ajouter et organiser les photos
1. Sur la fiche d'édition du véhicule, sélectionnez une ou plusieurs photos (**JPEG, PNG ou WebP**).
2. Le site crée automatiquement des versions légères et des miniatures pour garder un affichage rapide.
3. Définissez la **photo principale** (elle apparaît sur les cartes du catalogue et dans les partages réseaux sociaux), modifiez l'ordre d'affichage ou supprimez une photo inutile.
4. **Règle de publication :** un véhicule doit avoir au moins une photo principale pour passer au statut **Disponible**.

### Statuts, duplication et archivage
- **Brouillon** : visible uniquement dans le back-office.
- **Disponible** : visible sur le site, formulaire et bouton WhatsApp actifs.
- **Réservé** : visible sur le site avec le badge *Réservé*.
- **Vendu** : masqué du catalogue par défaut (sauf si l'option *Afficher les véhicules vendus* est activée dans les paramètres) et bouton WhatsApp désactivé.
- **Dupliquer** : crée une copie en *Brouillon* pour gagner du temps sur un véhicule similaire.
- **Supprimer (archiver)** : après confirmation, l'annonce est archivée et retirée du site sans effacer définitivement l'historique.

### Mettre un véhicule en promotion
- Renseignez un **Prix promotionnel** (strictement inférieur au prix normal) ainsi qu'une **Date de début** et une **Date de fin**.
- Le prix promotionnel et l'ancien prix barré s'affichent automatiquement sur le site uniquement pendant cette période.

---

## 5. Traiter les demandes clients (Leads)

![Gestion des demandes](images/admin-leads-desktop.png)

- Chaque formulaire envoyé depuis une fiche véhicule ou la page Contact apparaît dans **Demandes**.
- Filtrez par statut (*Nouvelle*, *En cours*, *Contacté*, *Clôturée*), par véhicule ou par période.
- Ouvrez une demande pour mettre à jour son statut et enregistrer des **notes internes** (visibles uniquement par votre équipe).
- Cliquez sur **Exporter CSV** pour télécharger la liste filtrée dans Excel ou LibreOffice.

---

## 6. Paramètres du site et WhatsApp (Super administrateur)

Dans **Paramètres** :
- **Nom de l'entreprise, adresse, ville, téléphone, e-mail** : affichés sur le site et utilisés pour le référencement Google.
- **Numéro WhatsApp** : saisissez le numéro au format international (ex. `+229...`). Tant qu'aucun numéro n'est enregistré, le bouton WhatsApp reste automatiquement masqué sur le site public.
- **Message WhatsApp prérempli** : personnalisez le modèle de message ouvert dans WhatsApp lorsqu'un visiteur clique depuis une fiche véhicule.
- **E-mail de notification des demandes** : si renseigné, vous recevez une alerte par e-mail à chaque nouvelle demande client.
- **Afficher les véhicules vendus** : choisissez si les véhicules vendus apparaissent ou non par défaut dans le catalogue et le sitemap.

---

## 7. Gérer les utilisateurs (Super administrateur)

Dans **Utilisateurs** :
- Créez des comptes *Administrateur* ou *Super administrateur*.
- Désactivez un compte qui n'a plus besoin d'accès (il est immédiatement bloqué sans supprimer son historique dans le journal).
- Envoyez un lien de réinitialisation de mot de passe ou générez un mot de passe temporaire.
- Par sécurité, le **dernier super administrateur actif** ne peut jamais être désactivé ni rétrogradé.
