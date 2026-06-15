# DIRASSA AI — CURSOR MASTER PROMPT
# Full Dashboard Rebuild — React + Tailwind + Framer Motion

Copy this entire file into Cursor and say: `Build step [N]`.

---

## ROLE & CONTEXT

You are a Senior Full-Stack Engineer building **Dirassa AI**, a Moroccan BAC preparation SaaS. The current dashboard is ugly and unprofessional: dark, empty, no stats, no data. You must rebuild the entire authenticated app UI from scratch to look like a **premium, modern SaaS** with clean light mode, white cards, professional data visualizations, and smooth animations.

Tech stack, do not change:

- Laravel 11 + Inertia.js
- React 18 + Vite
- Tailwind CSS v3
- Framer Motion 11
- Recharts
- MySQL

---

## BRAND IDENTITY — NEVER DEVIATE

```text
Primary blue:    #5B6CF9
Primary violet:  #8B5CF6
Gradient:        from-[#5B6CF9] to-[#8B5CF6] (135deg)
Accent indigo:   #6366F1
Success green:   #10B981
Danger red:      #EF4444
Warning amber:   #F59E0B

Page background: #F8F7FF
Card surface:    #FFFFFF
Surface-dark:    #F1F0FF
Text primary:    #1E1B4B
Text secondary:  #6B7280
Border:          #E5E3FF
Sidebar bg:      #FFFFFF
```

Score thresholds must be consistent everywhere:

- `>= 70%` → green badge `Réussi`
- `35–69%` → amber badge `Passable`
- `< 35%` → red badge `Échoué`

---

## LAYOUT SYSTEM

```text
SIDEBAR (220px fixed) | MAIN CONTENT (fluid)
white bg              | bg-[#F8F7FF]
shadow-r              | scrollable
```

Sidebar:

- Fixed left, 220px wide, white, `border-r border-[#E5E3FF]`
- Logo: gradient `D` icon + `Dirassa AI` text
- Student avatar circle initials + name + subject badge
- Nav items: icon + label
- Hover: `hover:bg-indigo-50`
- Active: `bg-indigo-50 border-l-4 border-[#5B6CF9] text-[#5B6CF9]`
- Bottom: premium upgrade card with gradient background

Top navbar:

- Full width minus sidebar
- Left: `Bonjour, [Prénom] 👋` + today's date
- Center: search bar with placeholder `Chercher un cours, exercice...`
- Right: notification bell + avatar dropdown

---

## REUSABLE COMPONENTS — BUILD FIRST

### `StatCard.jsx`

White card, rounded-2xl, shadow-sm.

Props:

```js
{ value, label, icon, iconBg, trend, trendLabel }
```

Rules:

- Colored icon square, `36x36`, `rounded-lg`, top-right
- Large value: `text-2xl font-bold text-[#1E1B4B]`
- Label: `text-sm text-gray-500`
- Optional trend chip below
- Green trend for positive
- Red trend for negative

### `ProgressRing.jsx`

SVG circular progress ring.

Props:

```js
{ percent, size = 80, strokeWidth = 6, color }
```

Rules:

- Green if `> 70`
- Amber if `35–70`
- Red if `< 35`
- Center text: `{percent}%`

### `ScoreBar.jsx`

Horizontal progress bar.

Props:

```js
{ score, maxScore = 20, label, exerciseCount }
```

Rules:

- Uses score thresholds
- Shows `12.5 / 20`
- Shows `(32 exercices)`

### `SubjectBadge.jsx`

Colored pill badge.

Props:

```js
{ subject }
```

Subject colors from `subjectColor.js`:

```js
SVT       -> teal    (#0F766E bg, #CCFBF1 light)
PC        -> violet  (#7C3AED bg, #EDE9FE light)
Math      -> blue    (#1D4ED8 bg, #DBEAFE light)
Français  -> pink    (#BE185D bg, #FCE7F3 light)
Arabe     -> amber   (#B45309 bg, #FEF3C7 light)
Anglais   -> green   (#15803D bg, #DCFCE7 light)
Philo     -> indigo  (#4338CA bg, #E0E7FF light)
```

### `Modal.jsx`

Rules:

- `AnimatePresence`
- Backdrop blur overlay
- Framer animation: scale `0.95 → 1`, opacity `0 → 1`
- White card, rounded-2xl, max-w-lg
- Header: title + close button
- Body and footer slots

### `Button.jsx`

Variants:

- `primary`: `bg-gradient-to-br from-[#5B6CF9] to-[#8B5CF6] text-white`
- `ghost`: `border border-[#E5E3FF] text-[#1E1B4B] hover:bg-[#F1F0FF]`
- `danger`: `bg-red-500 text-white`

Sizes:

- `sm`
- `md`
- `lg`

All variants use:

```jsx
whileTap={{ scale: 0.97 }}
```

---

## PAGE 1 — DASHBOARD `/dashboard`

Row 1: 4 stat cards with stagger animation.

| Card | Value | Label | Icon | Icon bg | Trend |
|---|---|---|---|---|---|
| Score Global | 14.5 / 20 | Moyenne générale | chart-bar | violet-100 | +0.8 cette semaine |
| Temps d'étude | 24h 30min | Ce mois-ci | clock | blue-100 | 3h aujourd'hui |
| Cours terminés | 12 / 38 | Cours complétés | book | teal-100 | progress bar 31% |
| Bac Readiness | 58% | Préparation Bac | target | amber-100 | small ProgressRing |

Row 2:

- Left, 60%: `Cours en cours`, last 2 visited courses
- Right, 40%: `Planning du jour`, 3 session blocks

Row 3:

- Left: `Statistiques par matière`, Recharts donut chart
- Right: `Derniers résultats d'exercices`, table with score badges

Row 4:

- Full width: `Meilleurs élèves cette semaine`
- Table: Rang, Étudiant, Ville, Score /20, Exercices, Progression
- Current student row: `border-l-4 border-[#5B6CF9] bg-indigo-50`

Row 5:

- Left: `Notifications récentes`
- Right: `Examens Bac disponibles`

---

## PAGE 2 — COURSES `/courses`

Top bar:

- Title: `Mes Cours`
- Subject tabs: Tous, SVT, PC, Math, Français, Arabe, Anglais, Philo
- Search input
- Difficulty toggle: Tous, Facile, Moyen, Avancé

Course cards grid:

- Desktop: 3 columns
- Tablet: 2 columns
- Mobile: 1 column

Each card:

- 16:9 YouTube thumbnail
- SubjectBadge
- Chapter label
- Bold course title
- Duration chip
- Difficulty badge
- Progress bar
- Status: `Non commencé`, `En cours`, `Terminé`
- CTA button
- Premium lock overlay when needed

Pagination: 12 per page.

---

## PAGE 3 — COURSE DETAIL `/courses/:id`

Single column, max-width 900px, centered.

Sections:

1. Video
2. Course info
3. Generate exercises
4. Exercises list

Video:

- YouTube embed, privacy-enhanced
- 16:9 rounded-2xl
- Progress tracking: `POST /api/courses/{id}/progress`
- Display: `Tu as regardé 8min / 14min`
- Exercises locked until 80% watched

Generate exercises:

- Collapsible
- Amber trigger button: `✨ Générer des exercices IA`
- Type: QCM / Problème
- Difficulty
- Count 1–10
- Spinner loading state

---

## PAGE 4 — EXERCISE `/exercises/:id`

Anti-cheat system is critical.

Required:

1. Tab switch detection
2. Window blur detection
3. Copy/paste block
4. Timer with auto-submit
5. Fullscreen suggestion toast

Rules:

- Easy: 3 minutes
- Medium: 5 minutes
- Hard: 8 minutes
- Second violation auto-submits

Result state:

- Correct: green card + confetti + points animation
- Wrong: red card + shake animation + correct answer + explanation
- Wrong answers show remediation suggestions

PDF correction download after all exercises are finished:

```text
GET /api/exercises/correction-pdf/{course_id}
```

---

## PAGE 5 — HOMEWORK / AI HELP `/homework`

Two-column layout.

Left:

- Subject dropdown
- Textarea max 600 characters
- Image attach button
- Gradient button: `Demander à l'IA`
- Free plan usage counter
- Upgrade banner when limit reached

Right:

- Empty state
- AI response card
- Typing animation
- Actions: Copier, Sauvegarder, Régénérer
- Rate: Utile / Pas utile

Bottom:

- Question history

---

## PAGE 6 — STUDY PLAN `/study-plan`

Header:

- `Mon Planning d'étude`
- Week navigation
- Regenerate button

Calendar:

- 7 days x 3 slots
- Matin, Après-midi, Soir
- Today column highlighted
- Session cards with subject chip, topic, duration
- Done state green
- Empty cells dashed with plus button

Generate dialog:

- Intensity: Légère, Normale, Intensive
- Focus: Toutes matières, SVT+PC, Matières faibles

---

## PAGE 7 — EXAMS `/exams`

Filters:

- Year pills
- Session toggle
- Subject filter

Exam cards:

- Year badge
- Session chip
- SubjectBadge
- Description
- Preview button
- Download button
- Premium lock overlay

PDF viewer modal:

- Full-screen
- PDF.js embed
- Zoom controls
- Page navigation
- Download button

---

## PAGE 8 — LEADERBOARD `/leaderboard`

Top:

- Podium for top 3
- Animated entrance

Filters:

- Period
- City
- Subject

Table:

- Rank
- Student
- City
- Score /20
- Exercises
- Streak
- Points

Current user row:

```text
border-l-4 border-[#5B6CF9] bg-indigo-50
```

---

## PAGE 9 — AI TOOLS `/ai-tools`

Tools grid, 2 x 3 cards:

1. Résumé de cours
2. Fiches de révision
3. Questions probables
4. Vérificateur de réponse
5. Explication de schéma
6. Analyse de progression

Each card:

- Gradient icon
- Tool name
- Description
- Usage count
- CTA button

Tool modal:

- Tool-specific form
- Generate button
- AI loading state
- Result with copy/download

---

## PAGE 10 — NOTIFICATIONS `/notifications`

Header:

- `Notifications`
- `Tout marquer comme lu`

Filter tabs:

- Toutes
- Non lues
- Points
- Planning
- Examens
- Système

Notification types:

- points earned
- rank change
- study reminder
- exam available
- AI response
- streak
- anti-cheat

---

## PAGE 11 — PROFILE `/profile`

Sections:

1. Header card
2. Achievements
3. Edit profile
4. Security

Header card:

- Gradient background
- Large avatar
- Full name
- BAC SVT badge
- School
- City
- Quick stats

Achievements:

- Earned badges full color
- Locked badges dimmed with lock

Progress:

- ScoreBar per subject

---

## PAGE 12 — SETTINGS `/settings`

Sections:

1. Notifications
2. Étude
3. Langue & Affichage
4. Compte

Must include:

- Toggles
- Radio buttons
- Time picker
- Data download
- Reset planning
- Delete account with confirmation

---

## PAGE 13 — PAYMENT `/payment`

Header:

- `Débloquez tout le potentiel de Dirassa AI`
- Monthly / yearly toggle

Cards:

- Gratuit
- Premium
- Famille

Payment methods:

- CMI
- PayPal
- Virement bancaire

FAQ accordion.

---

## ONBOARDING WIZARD `/onboarding`

Four steps:

1. Schedule upload
2. Level assessment
3. AI analysis
4. Results and confirmation

Use `AnimatePresence`.

Guard:

- If `onboarding_complete === true`, redirect to `/dashboard`.

---

## ANIMATIONS

Use these consistently:

```js
const pageVariants = {
  initial: { opacity: 0, y: 20 },
  animate: { opacity: 1, y: 0, transition: { duration: 0.3 } },
};

const containerVariants = {
  animate: { transition: { staggerChildren: 0.08 } },
};

const wrongVariants = {
  animate: { x: [0, -8, 8, -8, 8, 0], transition: { duration: 0.5 } },
};
```

Use `layoutId="activeNav"` for sidebar active indicator.

---

## FILE STRUCTURE

```text
resources/js/
├── utils/
├── Components/
│   ├── common/
│   ├── Layout/
│   ├── Dashboard/
│   ├── Courses/
│   ├── Exercises/
│   ├── Onboarding/
│   └── AITools/
└── Pages/
    ├── Auth/
    └── App/
```

---

## CODE STANDARDS

- File path comment on line 1
- Max 200 lines per component, 300 per page
- No `console.log`
- No API keys in JS/JSX
- Tailwind only, no inline styles except Framer Motion values
- Every async block uses try/catch
- Every list has loading, empty, and error state
- Subject colors only from `subjectColor.js`
- Score labels only from `scoreLabel.js`
- UI text in French by default
- Scores displayed as `X/20`
- Premium locks show upgrade nudge
- Reuse components
- No duplicate data fetching
- RTL support when Arabic selected

---

## BACKEND ADDITIONS NEEDED

Migrations:

```php
$table->json('schedule_data')->nullable();
$table->json('subject_levels')->nullable();
$table->integer('bac_readiness')->default(0);
$table->boolean('onboarding_complete')->default(false);
$table->integer('weeks_until_bac')->nullable();
$table->json('youtube_metadata')->nullable();
$table->integer('duration_seconds')->nullable();
$table->integer('time_spent_seconds')->nullable();
$table->integer('violations_count')->default(0);
$table->boolean('auto_submitted')->default(false);
```

Controllers:

- `OnboardingController`
- `VideoProgressController`
- `CorrectionPdfController`
- `AIToolsController`

DomPDF:

```bash
composer require barryvdh/laravel-dompdf
```

---

## BUILD ORDER

Step 1: `tailwind.config.js`, `animations/variants.js`, all 5 `utils/` files

Step 2: Reusable components

Step 3: Layout

Step 4: DB migrations and models

Step 5: Seeders

Step 6: Backend controllers

Step 7: Routes

Step 8: Dashboard

Step 9: Courses

Step 10: Course detail

Step 11: Exercise page with anti-cheat

Step 12: Exercises list

Step 13: Homework

Step 14: Study plan

Step 15: Exams

Step 16: Leaderboard

Step 17: AI tools

Step 18: Notifications

Step 19: Profile

Step 20: Settings

Step 21: Payment

Step 22: Onboarding wizard

---

## STARTER MESSAGE TO CURSOR

Paste this entire file, then send:

```text
You have the full specification for Dirassa AI. Start with Build step 1: create tailwind.config.js with the brand colors, resources/js/animations/variants.js with all Framer Motion variants, and all 5 utility files in resources/js/utils/. End your response with ✅ Done Step 1 — Ready for Step 2.
```

Then for each next step say:

```text
Build step [N]
```

---

Dirassa AI — Cursor Master Prompt v2.0
