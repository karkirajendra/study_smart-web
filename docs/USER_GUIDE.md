# StudySmart user guide

StudySmart builds a study plan around your deadlines, the time you have each day, and how well you know each topic. This guide has two parts: one for students, and one for the staff who manage content and accounts.

---

## Part 1: Students

### 0. Your dashboard

**Today** is your home screen. It shows six numbers: planned minutes today, what you have finished, your study streak, minutes completed this week, flashcards due, and your next deadline. Below these are today's plan (with the reason for each item), your progress in each subject, the next seven days, and upcoming deadlines.

### 1. Create your account and sign in

1. Open the site and choose **Create account**.
2. Enter your full name, email address, and a password. A password needs at least 10 characters, with at least one letter and one number. The checklist under the fields shows what is still missing, and **Create account** stays disabled until the password and its confirmation match.
3. Open the link in the verification email. You cannot sign in until the address is verified. You can ask for a new link from the sign-in page.
4. Sign in. If two-factor sign-in is on, enter the 6-digit code from your authenticator app, or one of your recovery codes.

After five failed sign-in attempts the account is locked for 15 minutes. This protects your account; wait, or use **Forgot password**.

### 2. Set up your plan (Onboarding)

The **Set up your study plan** page lists the steps in order:

1. **Choose subjects.** Pick the subjects you are studying. Each one shows its topics.
2. **Set your weekly availability.** Choose the days and times you can study. If you set no time, the plan has nothing to fill, and the plan says so.
3. **Add deadlines.** Add assignments, exams, and other tasks with a due date and the time they will take.

Once these are done, your plan is generated automatically.

### 3. Today

The dashboard shows **Next seven days** and today's plan:

- Each item has a time, a length, and a reason ("Due in 2 days; earliest deadline first.").
- Select **Why this?** on an item to see how its priority was worked out.
- Tick items off as you complete them. Skipped or deferred items are kept so you can see what was left out.
- If the plan shows a warning (for example, a deadline cannot be met in the time available), act on it early: add time, or move the deadline.

### 4. Subjects and topics

- Open a subject to see its topics, and their order and prerequisites.
- Topics marked **Locked** need earlier topics to be mastered first. The reason is shown on the topic.
- Open a topic to take its **assessment** (multiple-choice questions), review its **flashcards**, and open its **resources** (notes, videos, articles, books, exercises).

### 5. Assessments and mastery

- Answer the questions and submit. Your score updates your **mastery** for the topic, which moves gradually: one good result does not make a topic mastered.
- An assessment with fewer than five scored questions is not counted as evidence.
- Mastery bands: developing and mastered. Topics you have mastered unlock the topics that depend on them.

### 6. Flashcard reviews

- A flashcard review schedule spaces out the cards you find hard, so you see them again sooner, and the easy cards less often.
- Rate each card from "Again" to "Easy". Duplicate ratings for the same card in one session are ignored.
- Cards that are due are added to your plan as a revision block. The block is capped at a quarter of the day's remaining study time, so new study still fits. Any cards not reviewed show as a backlog.

### 7. Reviews, catch-up, and rhythm

- **Last week** (Weekly review): planned against completed minutes for each day, and your weekly target.
- **Catch-up**: when items have slipped, this shows what is overdue and offers to move it into the coming days.
- **Your progress** (Analytics): mastery per topic, and a grid of your study rhythm across the weeks.

### 8. Notifications and reminders

- **Notifications** lists plan updates and reminders inside the app.
- Reminders for the day's plan, deadlines, and reviews are emailed at the times you choose. Reminders are sent in your own time zone, and each reminder is sent once.

### 9. Security and privacy

Open **Password & 2FA** from the account menu.

- **Change password.** You will be asked for your current password. You will receive an email confirming the change.
- **Two-factor sign-in.** Scan the QR code with an authenticator app, then enter the 6-digit code to turn it on. Save the recovery codes somewhere safe. Each code works once. You can generate new recovery codes from the same page, which replaces the old ones.
- **Sessions.** The list shows where you are signed in. Sign out any session you do not recognise, and change your password straight away if you do not recognise any of them.
- **Export your data.** You can download a copy of your data (profile, plan, progress, and reviews) as a file.
- **Delete account.** This permanently removes your account and data. It asks you to confirm. Deletion cannot be undone.

### 9b. Notifications

**Notifications** groups your messages by day (today, yesterday, earlier this week, earlier). Each kind has its own icon and colour. Use **Unread** to see only what you have not opened. Opening a notification marks it as read.

### 10. Weekly availability and changes

Changing your availability or a deadline regenerates the plan for the days affected. Items you have completed or marked in progress are kept.

---

## Part 2: Staff (admin app)

Staff sign in to the admin app with an account that has a role. Menu items you cannot use are hidden. The roles are:

| Role | What it allows |
| --- | --- |
| **Student** | Uses the student app only. No access to the admin app. |
| **Content manager** | Manages subjects, topics, questions, flashcards, resources, FAQs, testimonials, the CMS pages, and the site settings. |
| **Admin** | Everything a content manager can do, plus staff accounts, roles, the mail templates and mail log, the audit log, the algorithm settings, and the evaluation and relevance screens. |

### 0. Dashboard

The admin home shows activity over the last two weeks (study items completed and new sign-ups), new messages, emails sent and failed, recent sign-ups and messages, and recent changes. A **set-up checklist** lists what a new site still needs: a logo, contact details, a real mail server, a reply-to address, a published subject, two-factor sign-in on an administrator account, and social links. Items not yet done link to the place to fix them.

### 1. Content

- **Subjects** and **topics**: create and publish. Unpublished topics are not shown to students.
- **Topic detail**: set prerequisites, estimated time, importance, and keywords. Keywords drive search and recommendations.
- **Questions, flashcards, and resources**: each question has a version number. Editing a published question creates a new version, so past attempts keep their original wording.
- **Curriculum import**: a reviewed file can be loaded with `php artisan studysmart:import-curriculum`. Use a dry run first (see `docs/PRODUCTION.md`).

### 2. Blog, news, notices and galleries

- **Blog posts** and **blog categories**, **news and updates**, and **notices** share one editor. Give each item a title and body, an optional cover image, and a publish date. Leave the publish date empty to show it straight away.
- **Galleries** hold a cover image and a name. Add **gallery images** and set the gallery's slug in the image's "Gallery (slug)" field to put them in that gallery.
- Each item has a web address (slug) made from its title. Change it only before publishing, because links may already point to it.
- Use the switch in the list to publish or unpublish an item without opening it.
- The public pages are at `/blog`, `/news`, `/notices`, `/gallery`, and `/downloads` on the student site.

### 2a. Media library, downloads and site content

- **Media library**: upload an image or document once, then use **Copy link** to paste its address into any content. Deleting a file breaks any page that still links to it.
- **Downloads** are documents students can save from `/downloads`.
- **Sliders**, **popups**, **menu items**, **team**, **our services**, and **certifications** are managed in the same way. Sliders and popups appear on the home page; menu items control the links in the site menus.
- **Vacancies** (careers) open applications on `/vacancies`. Applicants send their résumé and a cover note. Each one lands in **Messages**.

### 2b. Messages

- **Messages** holds everything sent through the public site: contact-form enquiries and job applications.
- Filter by type (enquiries or applications) and by status (new, read, replied, archived). Opening a message marks it as read.
- Add an internal note that only staff can see, and use **Reply by email** to answer. Setting the status to "replied" keeps track of who has been answered.

### 2c. Your profile, password and two-factor sign-in

Open **Profile and security** from the account menu (top right).

- **Profile**: change your name or email. A new email must be verified again.
- **Password and two-factor**: change your password, which signs out every other device. Set up two-factor sign-in with an authenticator app. Save the recovery codes shown after setup; they are shown once. Create new recovery codes or turn two-factor off with your password.
- **Devices**: the places you are signed in. Sign out a device you do not recognise. Signing out your own device takes you to the sign-in page.
- **Activity**: the recent changes you have made, with the time and IP address.

When two-factor sign-in is on, the sign-in page asks for the 6-digit code after your password. Use a recovery code if you cannot use the app.

### 2e. Site settings

Open **Site settings**. Settings are grouped in the side menu, and each has a short hint:

- **General**: site name, tagline, and maintenance mode. When maintenance mode is on, visitors and students see the maintenance message. Staff can still sign in and work.
- **Logo & colours**: the header logo, a separate logo for emails (a PNG, because email programs do not show SVG), the browser icon, and the primary and accent colours.
- **Home page**: headline, subheading, the main button, features, "How it works" steps, and which sections show (steps, testimonials, FAQ link).
- **Contact details**, **Social links**, and **Footer** (text, copyright line, and footer links, one per line as `Label | URL`).
- **Emails**: sender name, reply-to address, signature, footer note, and whether to show social links.
- **Search & sharing**: title suffix, description, keywords, the image shared on social media, and whether search engines may index the public pages.

Save once for all changes. The **Unsaved changes** label and the dot next to each section show what is not saved yet.

### 2d. Site content

- **CMS pages**, **FAQs**, **testimonials**, and **site settings** (name, contact details, logo, footer text) are managed here. Changes appear on the public site straight away.
- Every destructive action asks you to confirm first.

### 3. Mail

- **Email templates** can be edited for each message (verification, password reset, password changed, two-factor changes, account locked, account deleted, staff invitation, and the plan-ready message). Each template lists the placeholders you may use. Editing a template does not change the code.
- **Mail log** shows each message: queued, sent, or failed, with the number of attempts and the error. A failed message can be checked here; the queue worker must be running for messages to be sent.

### 4. Staff and access

- **Staff** lists accounts with a role. Invite a new staff member by email. The invitation email lets them set their own password; the account cannot be used before that.
- **Audit log** records who changed what and when, with IP addresses. Passwords, two-factor secrets, and recovery codes are never recorded.

### 5. Algorithm settings

The **Algorithm configs** screen holds the mastery, revision, and scheduling values. Each saved set has a version and can be made active. Changing a value affects new plans only; existing plans keep the settings they were made with.

### 6. Evaluation

- **Evaluation** runs the planner and the mastery estimator against simple baselines on synthetic student data, and shows the results in plain language. Each run uses a fixed seed, so results can be reproduced.
- **Relevance** holds human judgements of how well each resource fits a topic. Reviewers score items independently; the screen reports precision only for queries where every result has been judged.
