<?php

namespace App\Services;

class PlannerQuizService
{
    public function questions(string $lessonId, string $lessonTitle, string $subject, ?string $contentLanguage = null): array
    {
        $policy = app(LearningContentPolicy::class);
        $language = $contentLanguage ?: $policy->quizLanguage($subject);

        return match ($policy->subjectKey($subject)) {
            'arabic' => $this->arabicQuestions($lessonTitle),
            'french' => $this->frenchQuestions($lessonTitle),
            'english' => $this->englishQuestions($lessonTitle),
            'math' => $language === 'ar' ? $this->arabicMathQuestions($lessonTitle) : $this->mathQuestions($lessonTitle),
            'islamic' => $this->islamicQuestions($lessonTitle),
            'history_geography' => $language === 'ar' ? $this->arabicSubjectQuestions($lessonTitle, 'التاريخ والجغرافيا') : $this->historyGeographyQuestions($lessonTitle),
            'physics_chemistry' => $language === 'ar' ? $this->arabicSubjectQuestions($lessonTitle, 'الفيزياء والكيمياء') : $this->physicsChemistryQuestions($lessonTitle),
            'svt' => $language === 'ar' ? $this->arabicSubjectQuestions($lessonTitle, 'علوم الحياة والأرض') : $this->svtQuestions($lessonTitle),
            'philosophy' => $language === 'ar' ? $this->arabicSubjectQuestions($lessonTitle, 'الفلسفة') : $this->philosophyQuestions($lessonTitle),
            default => $this->frenchQuestions($lessonTitle),
        };
    }

    public function evaluate(array $questions, array $answers): array
    {
        $answerMap = collect($answers)->keyBy('question_id');
        $maxPoints = array_sum(array_column($questions, 'points'));
        $earned = 0;
        $gradedAnswers = [];

        foreach ($questions as $question) {
            $selected = $answerMap->get($question['id'])['selected_answer'] ?? null;
            $correct = $selected === $question['correct_answer'];
            $points = $correct ? $question['points'] : 0;
            $earned += $points;

            $gradedAnswers[] = [
                'question_id' => $question['id'],
                'selected_answer' => $selected,
                'correct_answer' => $question['correct_answer'],
                'correct' => $correct,
                'points' => $points,
            ];
        }

        $score = $maxPoints > 0 ? (int) round(($earned / $maxPoints) * 100) : 0;

        return [
            'score_result' => $this->scoreResult($score),
            'answers' => $gradedAnswers,
        ];
    }

    public function scoreResult(int $score): array
    {
        if ($score >= 70) {
            return [
                'score_pct' => $score,
                'points' => 50,
                'tier' => 'excellent',
                'emoji' => '🎉',
                'title' => 'Excellent !',
                'message' => 'Très bon travail, la leçon est validée.',
                'color' => '#1D9E75',
            ];
        }

        if ($score >= 55) {
            return [
                'score_pct' => $score,
                'points' => 0,
                'tier' => 'good',
                'emoji' => '👍',
                'title' => 'Bon travail',
                'message' => 'Tu progresses. Relis les points clés pour consolider.',
                'color' => '#639922',
            ];
        }

        if ($score >= 25) {
            return [
                'score_pct' => $score,
                'points' => 0,
                'tier' => 'warning',
                'emoji' => '🤔',
                'title' => 'À revoir',
                'message' => 'Revois la vidéo puis réessaie le quiz.',
                'color' => '#EF9F27',
            ];
        }

        return [
            'score_pct' => $score,
            'points' => 0,
            'tier' => 'retry',
            'emoji' => '😟',
            'title' => 'On réessaie',
            'message' => 'Reprends la vidéo calmement avant de refaire le quiz.',
            'color' => '#E24B4A',
        ];
    }

    private function subjectKey(string $subject): string
    {
        return match ($subject) {
            'Langue Arabe', 'Arabic Language & Literature', 'Arabe', 'Arabic' => 'arabic',
            'Français', 'French' => 'french',
            'Anglais', 'English' => 'english',
            'Mathématiques', 'Mathematics', 'Math' => 'math',
            'Éducation Islamique', 'Islamic Education' => 'islamic',
            'Histoire-Géographie', 'History-Geography', 'Histoire-Géo' => 'history_geography',
            'Physique-Chimie', 'Physics & Chemistry' => 'physics_chemistry',
            'SVT', 'Life & Earth Sciences' => 'svt',
            'Philosophie', 'Philosophy' => 'philosophy',
            default => 'french',
        };
    }

    private function build(array $items): array
    {
        return collect($items)->values()->map(function (array $item, int $index) {
            return [
                'id' => 'q' . ($index + 1),
                'question_text' => $item[0],
                'options' => $item[1],
                'correct_answer' => $item[2],
                'points' => 20,
            ];
        })->all();
    }

    private function containsArabic(string $text): bool
    {
        return preg_match('/\p{Arabic}/u', $text) === 1;
    }

    private function arabicSubjectQuestions(string $lessonTitle, string $subject): array
    {
        return $this->build([
            ["ما الهدف الأساسي من درس «{$lessonTitle}» في مادة {$subject}؟", ['فهم المفاهيم والمنهجية', 'حفظ العنوان فقط', 'تجاهل الأمثلة', 'تغيير المادة'], 'فهم المفاهيم والمنهجية'],
            ['ما أول خطوة لإنجاز تمرين مرتبط بهذا الدرس؟', ['قراءة المعطيات وتحديد المطلوب', 'كتابة الجواب النهائي مباشرة', 'إهمال القوانين', 'الاعتماد على التخمين'], 'قراءة المعطيات وتحديد المطلوب'],
            ['الجواب الجيد يجب أن يتضمن:', ['خطوات واضحة وتعليل مناسب', 'نتيجة بدون شرح', 'كلاما خارج الموضوع', 'فراغا في ورقة الجواب'], 'خطوات واضحة وتعليل مناسب'],
            ['كيف تتحقق من فهمك للدرس؟', ['أشرح الطريقة بأسلوبي وأطبقها', 'أغلق الفيديو فقط', 'أحفظ كلمة واحدة', 'أتجاوز التمارين'], 'أشرح الطريقة بأسلوبي وأطبقها'],
            ['بعد مشاهدة الدرس يجب:', ['حل تمارين مرتبطة بنفس الدرس', 'الانتقال لمادة أخرى مباشرة', 'تجاهل الأخطاء', 'عدم المراجعة'], 'حل تمارين مرتبطة بنفس الدرس'],
        ]);
    }

    private function arabicMathQuestions(string $lessonTitle): array
    {
        $normalized = mb_strtolower($lessonTitle);

        if (str_contains($normalized, 'derivative') || str_contains($normalized, 'dériv') || str_contains($normalized, 'derive') || str_contains($normalized, 'مشتق')) {
            return $this->build([
                ['إذا كانت f(x)=x² فما مشتقتها؟', ['x', '2x', 'x²', '2'], '2x'],
                ['مشتقة مجموع دالتين (f+g) هي:', ['f’+g’', 'f’×g’', 'f+g’', 'f’/g’'], 'f’+g’'],
                ['إذا كانت f(x)=3x+1 فإن f’(x)=', ['3', 'x', '1', '3x'], '3'],
                ['تستعمل قواعد الاشتقاق من أجل:', ['حساب المشتقة بطريقة صحيحة', 'حساب المساحة فقط', 'رسم الهندسة', 'حساب احتمال'], 'حساب المشتقة بطريقة صحيحة'],
                ['أول خطوة قبل الاشتقاق هي:', ['تحديد نوع الدالة والقاعدة المناسبة', 'اختيار جواب عشوائي', 'تجاهل الأس', 'تغيير التمرين'], 'تحديد نوع الدالة والقاعدة المناسبة'],
            ]);
        }

        if (str_contains($normalized, 'integral') || str_contains($normalized, 'intégr') || str_contains($normalized, 'تكامل')) {
            return $this->build([
                ['ما الدالة الأصلية لـ 2x؟', ['x²', '2', 'x', '2x²'], 'x²'],
                ['يرمز للتكامل المحدد غالبا بـ:', ['∫ من a إلى b', 'f’(x)', 'lim', 'P(A)'], '∫ من a إلى b'],
                ['التكامل يساعد على حساب:', ['مساحة أو كمية متراكمة', 'مشتقة فقط', 'احتمال فقط', 'زاوية فقط'], 'مساحة أو كمية متراكمة'],
                ['قبل حساب تكامل يجب:', ['تحديد الحدود والدالة', 'إهمال الدالة', 'اختيار رقم عشوائي', 'تغيير المادة'], 'تحديد الحدود والدالة'],
                ['ما علاقة التكامل بالمشتقة؟', ['الدالة الأصلية عكس الاشتقاق', 'لا توجد علاقة', 'هو احتمال', 'هو هندسة فقط'], 'الدالة الأصلية عكس الاشتقاق'],
            ]);
        }

        return $this->arabicSubjectQuestions($lessonTitle, 'الرياضيات');
    }

    private function arabicQuestions(string $lessonTitle): array
    {
        return $this->build([
            ["ما الهدف الأساسي من درس «{$lessonTitle}»؟", ['فهم الفكرة الرئيسية', 'حفظ العنوان فقط', 'تجاهل الأمثلة', 'تغيير الموضوع'], 'فهم الفكرة الرئيسية'],
            ['ما أول خطوة عند تحليل نص عربي؟', ['قراءة النص بتركيز', 'كتابة الخاتمة مباشرة', 'إهمال الكلمات المفاتيح', 'نسخ السؤال'], 'قراءة النص بتركيز'],
            ['ما الذي يساعد على بناء جواب منظم؟', ['استخراج الأفكار والحجج', 'الإجابة عشوائيا', 'تكرار نفس الجملة', 'ترك السؤال فارغا'], 'استخراج الأفكار والحجج'],
            ['متى نعتبر الفهم جيدا؟', ['عندما نستطيع شرح الفكرة بأسلوبنا', 'عندما ننهي الفيديو فقط', 'عندما نحفظ كلمة واحدة', 'عندما لا نجيب'], 'عندما نستطيع شرح الفكرة بأسلوبنا'],
            ['ما أفضل عمل بعد الدرس؟', ['إنجاز اختبار قصير للتحقق من الفهم', 'إغلاق المنصة', 'تجاوز التمارين', 'عدم مراجعة الدرس'], 'إنجاز اختبار قصير للتحقق من الفهم'],
        ]);
    }

    private function frenchQuestions(string $lessonTitle): array
    {
        return $this->build([
            ["Quel est l’objectif principal de la leçon « {$lessonTitle} » ?", ['Comprendre l’idée principale', 'Ignorer les exemples', 'Copier le titre', 'Changer de matière'], 'Comprendre l’idée principale'],
            ['Quelle est la première étape pour analyser un texte ?', ['Lire attentivement', 'Répondre sans lire', 'Commencer par la conclusion', 'Éviter les mots clés'], 'Lire attentivement'],
            ['Une bonne réponse doit être :', ['Organisée et justifiée', 'Très courte sans preuve', 'Hors sujet', 'Copiée au hasard'], 'Organisée et justifiée'],
            ['Comment vérifier la compréhension ?', ['Expliquer avec ses propres mots', 'Fermer la vidéo', 'Sauter le quiz', 'Lire seulement le titre'], 'Expliquer avec ses propres mots'],
            ['Après la vidéo, il faut :', ['Répondre au quiz de validation', 'Ignorer les exercices', 'Changer de compte', 'Ne rien faire'], 'Répondre au quiz de validation'],
        ]);
    }

    private function englishQuestions(string $lessonTitle): array
    {
        return $this->build([
            ["What is the main goal of the lesson '{$lessonTitle}'?", ['Understand the key idea', 'Skip the examples', 'Copy the title only', 'Change the subject'], 'Understand the key idea'],
            ['In reading comprehension, the first step is to:', ['Read the questions and scan the text', 'Write the essay first', 'Ignore keywords', 'Guess every answer'], 'Read the questions and scan the text'],
            ['A strong answer should be:', ['Clear and supported by evidence', 'Random', 'Unrelated to the text', 'Empty'], 'Clear and supported by evidence'],
            ['How can you check understanding?', ['Explain the idea in your own words', 'Close the video', 'Skip the quiz', 'Memorize one word only'], 'Explain the idea in your own words'],
            ['After watching the lesson, you should:', ['Complete the validation quiz', 'Ignore practice', 'Open another account', 'Do nothing'], 'Complete the validation quiz'],
        ]);
    }

    private function mathQuestions(string $lessonTitle): array
    {
        return $this->build([
            ["Dans « {$lessonTitle} », que faut-il identifier en premier ?", ['Les données et la méthode', 'La réponse finale seulement', 'Une phrase au hasard', 'Le nom du professeur'], 'Les données et la méthode'],
            ['Pour résoudre un exercice de mathématiques, on doit :', ['Justifier chaque étape', 'Sauter les calculs', 'Copier sans comprendre', 'Éviter les définitions'], 'Justifier chaque étape'],
            ['Si une limite ou une dérivée est demandée, la bonne approche est :', ['Choisir la règle adaptée', 'Répondre sans méthode', 'Ignorer les conditions', 'Changer de chapitre'], 'Choisir la règle adaptée'],
            ['Une erreur fréquente est :', ['Oublier les conditions d’application', 'Écrire toutes les étapes', 'Vérifier le résultat', 'Lire l’énoncé'], 'Oublier les conditions d’application'],
            ['Après la vidéo, le quiz sert à :', ['Vérifier la maîtrise de la méthode', 'Remplacer tout le cours', 'Éviter les exercices', 'Décorer la page'], 'Vérifier la maîtrise de la méthode'],
        ]);
    }

    private function islamicQuestions(string $lessonTitle): array
    {
        return $this->build([
            ["ما الهدف من درس «{$lessonTitle}» في التربية الإسلامية؟", ['فهم المفاهيم والقيم', 'حفظ العنوان فقط', 'تجاهل النصوص', 'عدم الإجابة'], 'فهم المفاهيم والقيم'],
            ['عند دراسة نص شرعي يجب أولا:', ['فهم السياق والمعاني', 'تجاوز النص', 'كتابة جواب عشوائي', 'تغيير المادة'], 'فهم السياق والمعاني'],
            ['الجواب الجيد في التربية الإسلامية يعتمد على:', ['المفهوم والدليل والقيمة', 'الرأي فقط', 'كلمة واحدة', 'غياب التعليل'], 'المفهوم والدليل والقيمة'],
            ['كيف نتحقق من الفهم؟', ['ربط المفهوم بسلوك أو قيمة', 'إغلاق الفيديو فقط', 'عدم حل الاختبار', 'تجاهل الدرس'], 'ربط المفهوم بسلوك أو قيمة'],
            ['بعد نهاية الدرس يجب:', ['إنجاز اختبار الفهم', 'ترك المنصة', 'تجاوز التمارين', 'عدم المراجعة'], 'إنجاز اختبار الفهم'],
        ]);
    }

    private function historyGeographyQuestions(string $lessonTitle): array
    {
        return $this->build([
            ["Quel est le but de la leçon « {$lessonTitle} » ?", ['Comprendre les documents et les idées clés', 'Mémoriser la date seulement', 'Ignorer la carte', 'Changer de sujet'], 'Comprendre les documents et les idées clés'],
            ['En Histoire-Géographie, un document sert à :', ['Justifier une réponse', 'Remplacer toute la leçon', 'Décorer la copie', 'Éviter l’analyse'], 'Justifier une réponse'],
            ['Une réponse organisée contient :', ['Introduction, idées, preuves', 'Une phrase sans preuve', 'Seulement le titre', 'Aucun exemple'], 'Introduction, idées, preuves'],
            ['Pour analyser une carte, il faut regarder :', ['Titre, légende et espace étudié', 'La couleur préférée', 'Le hasard', 'Seulement la taille'], 'Titre, légende et espace étudié'],
            ['Le quiz après vidéo permet de :', ['Vérifier la méthode et la compréhension', 'Éviter les documents', 'Sauter la leçon', 'Changer de matière'], 'Vérifier la méthode et la compréhension'],
        ]);
    }

    private function physicsChemistryQuestions(string $lessonTitle): array
    {
        return $this->build([
            ["Dans « {$lessonTitle} », que faut-il repérer d’abord ?", ['Grandeurs, unités et lois', 'La réponse finale seulement', 'La couleur du schéma', 'Une phrase au hasard'], 'Grandeurs, unités et lois'],
            ['Une formule physique doit être utilisée avec :', ['Ses conditions et unités', 'Aucune unité', 'Un résultat inventé', 'Un dessin uniquement'], 'Ses conditions et unités'],
            ['En chimie, l’équation ou le tableau sert à :', ['Organiser les quantités', 'Décorer la copie', 'Éviter le calcul', 'Remplacer la justification'], 'Organiser les quantités'],
            ['Une bonne résolution contient :', ['Données, relation, calcul, conclusion', 'Seulement un nombre', 'Aucune unité', 'Un résumé hors sujet'], 'Données, relation, calcul, conclusion'],
            ['Le quiz vérifie surtout :', ['La compréhension de la loi ou méthode', 'La vitesse de clic', 'La couleur de la vidéo', 'Le hasard'], 'La compréhension de la loi ou méthode'],
        ]);
    }

    private function svtQuestions(string $lessonTitle): array
    {
        return $this->build([
            ["Quel est l’objectif de la leçon SVT « {$lessonTitle} » ?", ['Comprendre le mécanisme biologique ou géologique', 'Mémoriser le titre seulement', 'Ignorer les schémas', 'Changer de matière'], 'Comprendre le mécanisme biologique ou géologique'],
            ['En SVT, un schéma sert à :', ['Expliquer les relations entre éléments', 'Décorer la page', 'Remplacer toute justification', 'Éviter l’analyse'], 'Expliquer les relations entre éléments'],
            ['Une réponse scientifique doit contenir :', ['Observation, explication, conclusion', 'Un avis personnel seulement', 'Une phrase vague', 'Aucun vocabulaire'], 'Observation, explication, conclusion'],
            ['Pour comprendre un phénomène, il faut identifier :', ['Les étapes et les causes', 'Seulement la date', 'Une couleur', 'Le hasard'], 'Les étapes et les causes'],
            ['Le quiz après vidéo mesure :', ['La compréhension du mécanisme', 'Le temps passé sur la page', 'La taille du cours', 'La chance'], 'La compréhension du mécanisme'],
        ]);
    }

    private function philosophyQuestions(string $lessonTitle): array
    {
        return $this->build([
            ["Dans « {$lessonTitle} », que faut-il construire ?", ['Une problématique claire', 'Une réponse sans arguments', 'Une liste au hasard', 'Une conclusion immédiate'], 'Une problématique claire'],
            ['Un argument philosophique doit être :', ['Justifié et lié au problème', 'Copié sans lien', 'Très vague', 'Sans exemple'], 'Justifié et lié au problème'],
            ['La dissertation commence par :', ['Analyser le sujet et poser le problème', 'Écrire la conclusion', 'Ignorer les concepts', 'Réciter une phrase'], 'Analyser le sujet et poser le problème'],
            ['Un concept doit être :', ['Défini et discuté', 'Ignoré', 'Remplacé par un slogan', 'Laissé vide'], 'Défini et discuté'],
            ['Le quiz sert à vérifier :', ['La compréhension du problème et des arguments', 'La mémorisation d’un seul mot', 'La vitesse de lecture', 'Le hasard'], 'La compréhension du problème et des arguments'],
        ]);
    }
}
