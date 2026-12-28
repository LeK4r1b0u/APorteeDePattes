# A Portée de Pattes — aporteedepattes.fr

Site vitrine d'**A Portée de Pattes** (Audrey Chansel, éducatrice canine diplômée d'État) :
éducation canine bienveillante par renforcement positif, Hauts-de-Seine (92) et villes limitrophes.

Site **statique sur mesure** développé avec [Astro](https://astro.build) + [Tailwind CSS 4](https://tailwindcss.com),
destiné à être hébergé chez OVH. Aucun CMS, aucune dépendance lourde.

## Pages

- `/` — Accueil (approche, valeurs, appel à l'action)
- `/qui-suis-je/` — Parcours et valeurs d'Audrey
- `/prestations/` — Tarifs : bilan comportemental 95 €, séance 60 €, forfait 5 séances 300 €,
  promenade groupe 35 €, promenade individuelle 45 €
- `/contact/` — Formulaire de contact (handler PHP sécurisé sur OVH)
- `/mentions-legales/` — Mentions légales / RGPD

## Démarrage

```bash
npm install
npm run dev      # http://localhost:4321
npm run build    # sortie statique dans dist/
npm run preview  # prévisualise le build
```

## Déploiement (mutualisé OVH)

1. `npm run build`
2. Copier le contenu de `dist/` sur l'hébergement (SFTP/FileZilla ou déploiement Git OVH)
3. Le fichier `public/envoi-contact.php` est copié tel quel dans `dist/` : il traite
   le formulaire sur l'hébergement OVH (fonction `mail()`).
4. Définir sur l'hébergement les variables `APP_CONTACT_EMAIL` et `APP_CONTACT_FROM`.

### Sécurité du formulaire
- Honeypot anti-spam (champ `siteweb`)
- Rate limiting : 5 envois / 10 min / IP
- Validation et nettoyage serveur de toutes les entrées
- Consentement RGPD explicite

## Structure

```
├── public/            # statique copié tel quel (+ envoi-contact.php)
│   └── images/        # photos du site (dsc-0004-scaled.jpg = logo actuel)
├── src/
│   ├── components/    # Header, Footer, HeroBanner (s'efface au scroll)
│   ├── layouts/       # Layout global (SEO, Open Graph)
│   ├── pages/         # 5 pages du site
│   └── styles/        # global.css (Tailwind 4 + palette « forêt »)
└── astro.config.mjs   # site: https://aporteedepattes.fr
```

## Feuille de route projet

Voir la knowledge base « Refacto A portée de pattes » (roadmap détaillée) :
recette OVH → design fin → photos depuis LWS → audit sécurité → transfert du domaine LWS → OVH.

## Réflexe Git

Après chaque modification validée en local :

```bash
git add . && git commit -m "..." && git push
```
