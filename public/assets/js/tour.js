const tourHTML = `
  <div id="tour-spotlight"></div>
  <div id="tour-tooltip">
    <div class="tour-body" id="tour-text"></div>
    <div class="tour-footer">
      <button class="tour-close" onclick="Tour.end()">Skip</button>
      <button class="tour-next" onclick="Tour.next()">
        Next <span>&rarr;</span>
      </button>
    </div>
  </div>
  <button id="tour-replay-btn" onclick="Tour.restart()" title="Replay Tour">
    🎞️
  </button>
`;

const studentSteps = [
    {
        element: "#stats-bar",
        text: "Here you can track your current Level, XP Points, and collected Badges."
    },
    {
        element: "#learning-journey",
        text: "This is your Learning Journey! Browse quizzes by subject and start playing."
    },
    {
        element: "#leaderboard",
        text: "Check the Leaderboard to see how you rank against other students."
    },
    {
        element: "#badges",
        text: "View your earned Badges and achievements here."
    }
];

const teacherSteps = [
    {
        element: "#create-quiz-btn",
        text: "Ready to make a quiz? Click here to create new assessments for your students."
    },
    {
        element: "#manage-quizzes",
        text: "View, edit, or delete existing quizzes in this section."
    },
    {
        element: "#student-progress",
        text: "Monitor student performance, view XP, and export data to CSV."
    }
];

const createQuizSteps = [
    {
        element: "#quiz-title-group",
        text: "Start by giving your quiz a catchy title for your students."
    },
    {
        element: "#quiz-subject-group",
        text: "Select the subject this quiz belongs to."
    },
    {
        element: "#quiz-difficulty-group",
        text: "Choose an appropriate difficulty level."
    },
    {
        element: "#quiz-next-btn",
        text: "Once done, click here to move on to adding questions!"
    }
];

const addQuestionsSteps = [
    {
        element: "#question-text-group",
        text: "Type your question here. Make it clear and concise!"
    },
    {
        element: "#question-image-group",
        text: "Optional: Upload an image to make the question more engaging."
    },
    {
        element: "#question-choices-group",
        text: "Add multiple choices and select the radio button for the correct answer."
    },
    {
        element: "#add-question-btn",
        text: "Click here to save the question to your quiz."
    },
    {
        element: "#finish-quiz-btn",
        text: "When you're done adding all questions, click here to return to the dashboard."
    }
];

window.Tour = {
    steps: [],
    storageKey: 'dcquiz_tour_v1',
    currentStepIndex: 0,
    spotlight: null,
    tooltip: null,
    textContainer: null,

    init: function () {
        // Inject HTML
        if (!document.getElementById('tour-spotlight')) {
            document.body.insertAdjacentHTML('beforeend', tourHTML);
        }

        this.spotlight = document.getElementById('tour-spotlight');
        this.tooltip = document.getElementById('tour-tooltip');
        this.textContainer = document.getElementById('tour-text');

        // Determine which steps to use
        if (document.querySelector('#create-quiz-btn')) {
            this.steps = teacherSteps;
            this.storageKey = 'dcquiz_tour_teacher_v1';
        } else if (document.querySelector('#quiz-title-group')) {
            this.steps = createQuizSteps;
            this.storageKey = 'dcquiz_tour_create_v1';
        } else if (document.querySelector('#question-text-group')) {
            this.steps = addQuestionsSteps;
            this.storageKey = 'dcquiz_tour_add_questions_v1';
        } else {
            this.steps = studentSteps;
            this.storageKey = 'dcquiz_tour_student_v1';
        }

        // Check if seen
        // Check if seen
        const hasSeen = localStorage.getItem(this.storageKey);
        if (!hasSeen) {
            this.start();
        }

        // Handle Resize
        window.addEventListener('resize', () => {
            if (this.spotlight.style.opacity > 0) {
                this.showStep(this.currentStepIndex);
            }
        });
    },

    start: function () {
        this.currentStepIndex = 0;
        this.spotlight.style.opacity = 1;
        this.tooltip.classList.add('active');
        this.showStep(0);
    },

    restart: function () {
        this.start();
    },

    showStep: function (index) {
        if (index >= this.steps.length) {
            this.end();
            return;
        }

        const step = this.steps[index];
        const target = document.querySelector(step.element);

        if (!target) {
            console.warn("Tour target not found:", step.element);
            this.next(); // Skip
            return;
        }

        // Smooth scroll
        target.scrollIntoView({ behavior: 'smooth', block: 'center' });

        // Get Coordinates
        const rect = target.getBoundingClientRect();

        // Update Spotlight
        const padding = 10;
        this.spotlight.style.width = `${rect.width + (padding * 2)}px`;
        this.spotlight.style.height = `${rect.height + (padding * 2)}px`;
        this.spotlight.style.top = `${rect.top + window.scrollY - padding}px`;
        this.spotlight.style.left = `${rect.left + window.scrollX - padding}px`;

        // Update Tooltip Position
        // Logic: Try bottom, if adds scroll or offscreen, try top
        let top = rect.bottom + window.scrollY + 20;
        let left = rect.left + window.scrollX;

        // Basic boundary check (keep simple for now)
        if (left + 300 > window.innerWidth) {
            left = window.innerWidth - 320; // Anchor right
        }

        this.tooltip.style.top = `${top}px`;
        this.tooltip.style.left = `${left}px`;
        this.textContainer.innerText = step.text;
    },

    next: function () {
        this.currentStepIndex++;
        this.showStep(this.currentStepIndex);
    },

    end: function () {
        this.spotlight.style.opacity = 0;
        this.tooltip.classList.remove('active');

        setTimeout(() => {
            this.spotlight.style.top = '-9999px';
        }, 500);

        localStorage.setItem(this.storageKey, 'true');
    }
};

window.addEventListener('DOMContentLoaded', () => {
    Tour.init();
});
