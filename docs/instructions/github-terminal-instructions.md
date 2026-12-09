# Οδηγός Ροής Εργασίας στο Git & GitHub (μέσω CLI)

Αυτός ο οδηγός περιγράφει ακριβώς ποιες εντολές τρέχουμε στο τερματικό (CLI) και τι κάνουμε στο GitHub από τη στιγμή που ξεκινάμε ένα Jira Story μέχρι να ενσωματωθεί ο κώδικας στον production server.

> **Χρυσός Κανόνας για το branch `main`**
>
> Το `main` είναι το κύριο branch από το οποίο ανεβαίνει ο κώδικας στον **production server**. Πρέπει να είμαστε εξαιρετικά προσεκτικοί με το τι μπαίνει εκεί.
> * **Ποτέ** δεν δουλεύουμε απευθείας πάνω στο `main`.
> * **Ποτέ** δεν τρέχουμε `git push -f` στο `main`.
> * Αν δεν είμαστε 100% σίγουροι για κάποιο βήμα (ειδικά στο τελικό merge), **σταματάμε και επικοινωνούμε με τον Project Manager**.

---

## 1. Βασικές Έννοιες (με απλά λόγια)

| Όρος | Τι σημαίνει |
| :--- | :--- |
| **Branch (`main` / `SCRUM-22`)** | Ένα «παράλληλο αντίγραφο» του κώδικα. Δουλεύουμε σε ξεχωριστό branch για κάθε Story, ώστε να μην επηρεάζουμε το `main` μέχρι να ελεγχθεί η δουλειά μας. |
| **Commit** | Ένα «σημείο αποθήκευσης» (snapshot) των αλλαγών μας με ένα περιγραφικό μήνυμα. |
| **Pull Request (PR) / Merge Request (MR)** | Αίτημα στο GitHub για να ελεγχθεί ο κώδικας του branch μας και να ενωθεί στο `main`. *(Στο GitHub ονομάζεται Pull Request).* |
| **Draft PR** | Pull Request σε κατάσταση **προσχεδίου**. Δείχνει ότι η εργασία είναι ακόμα υπό εξέλιξη ή σε έλεγχο και αποτρέπει το κατά λάθος merge. |
| **Squash (με `rebase -i`)** | Η ένωση πολλών μικρών commits σε **ένα (1) καθαρό commit**. |
| **Rebase** | Η «μεταφορά» του commit μας πάνω στην πιο πρόσφατη έκδοση του `main`, ώστε να σιγουρευτούμε ότι δεν υπάρχουν συγκρούσεις (conflicts). |

---

## 2. Έναρξη Εργασίας Τοπικά (Developer)

Κάθε φορά που ξεκινάμε ένα νέο Jira Story (π.χ. `SCRUM-22`), φροντίζουμε πρώτα να έχουμε την πιο πρόσφατη έκδοση του `main` και δημιουργούμε το δικό μας branch.

### Βήματα

1. Μεταβαίνουμε στο `main` και κατεβάζουμε τις τελευταίες αλλαγές:
   ```bash
   git checkout main
   git fetch
   git pull
   ```
2. Δημιουργούμε ένα νέο branch με όνομα τον κωδικό του Jira Story:
   ```bash
   git checkout -b <<JIRA-STORY>>
   ```
   *Παράδειγμα:*
   ```bash
   git checkout -b SCRUM-22
   ```
3. Πλέον δουλεύουμε κανονικά στον κώδικα πάνω σε αυτό το branch.

---

## 3. Αποθήκευση Αλλαγών & Δημιουργία Draft Pull Request (Developer)

Μόλις έχουμε έτοιμο ένα πρώτο μέρος ή την ολοκλήρωση της υλοποίησης, ανεβάζουμε τις αλλαγές μας στο GitHub.

### 3.1. Commit & Push

1. Ελέγχουμε ποια αρχεία αλλάξαμε (για να σιγουρευτούμε ότι δεν ανεβάζουμε άσχετα ή ευαίσθητα αρχεία π.χ. `.env`):
   ```bash
   git status
   ```
2. Προσθέτουμε τις αλλαγές μας για commit:
   ```bash
   git add .
   ```
   *(Ή για συγκεκριμένα αρχεία: `git add path/to/file`)*
3. Κάνουμε commit ακολουθώντας **αυστηρά** το μοτίβο `<<JIRA-STORY>>: <<JIRA-STORY-TITLE>>`:
   ```bash
   git commit -m "SCRUM-22: Write down jira and github processes"
   ```
4. Ανεβάζουμε το branch στο GitHub (την πρώτη φορά με `-u origin`):
   ```bash
   git push -u origin SCRUM-22
   ```
   *(Σε επόμενα pushes στο ίδιο branch αρκεί απλά `git push`.)*

### 3.2. Δημιουργία Draft Pull Request στο GitHub

1. Μετά το `git push`, το τερματικό θα εμφανίσει ένα **link** του GitHub. Το αντιγράφουμε και το ανοίγουμε στον browser.
2. Ελέγχουμε προσεκτικά τα branches στην κορυφή της σελίδας:
   * **Base (προορισμός):** `main`
   * **Compare (πηγή):** το branch μας (π.χ. `SCRUM-22`)
3. Δίπλα στο πράσινο κουμπί, πατάμε το βελάκι και επιλέγουμε **Create draft pull request** *(πολύ σημαντικό να είναι **DRAFT** για τη ροή μας)*.
4. Ελέγχουμε το Story στο Jira: στην ενότητα **Development** (ή Deployments) θα πρέπει πλέον να εμφανίζεται συνδεδεμένο το Pull Request.

---

## 4. Καθαρισμός Ιστορικού (Squash σε 1 Commit) πριν το Review (Developer)

Κατά τη διάρκεια της υλοποίησης συνήθως κάνουμε πολλά μικρά commits και pushes. Πριν στείλουμε το Story για review, **ΠΡΕΠΕΙ** να τα ενώσουμε όλα σε **ένα (1) μοναδικό commit**.

> **Γιατί κάνουμε squash σε 1 commit;**
> * Κρατάει το ιστορικό του `main` καθαρό και ευανάγνωστο: **1 Jira Story = 1 commit**.
> * Διευκολύνει πολύ τον Reviewer να δει όλες τις αλλαγές μαζεμένες.
> * Αν κάτι σπάσει στην παραγωγή, μπορούμε να αναιρέσουμε ολόκληρο το Story με μία μόνο εντολή (`git revert`).

### Βήματα για Squash

1. Ελέγχουμε πόσα commits έχουμε κάνει στο branch μας (μετράμε τις γραμμές που βρίσκονται **πάνω** από το `origin/main` και πατάμε `q` για να βγούμε από τη λίστα):
   ```bash
   git log --oneline --graph --decorate
   ```
   *(Αν υπάρχει μόνο 1 commit πάνω από το `origin/main`, έχετε ήδη 1 commit και μπορείτε να παραλείψετε το squash.)*
2. Τρέχουμε interactive rebase με τον αριθμό των commits που μετρήσαμε (π.χ. αν έχουμε 5 commits):
   ```bash
   git rebase -i HEAD~5
   ```
3. Θα ανοίξει ένας text editor στο τερματικό με τη λίστα των commits μας, όπου κάθε γραμμή ξεκινάει με τη λέξη `pick`:
   ```text
   pick a1b2c3d SCRUM-22: Write down jira and github processes
   pick e4f5g6h fix typo
   pick i7j8k9l update docs
   pick m1n2o3p minor cleanup
   pick q4r5s6t final adjustments
   ```
4. Αφήνουμε την **1η γραμμή** ως `pick` (βεβαιωνόμαστε ότι έχει το σωστό μήνυμα `SCRUM-22: Τίτλος`) και αλλάζουμε το `pick` σε `f` (fixup) σε **όλες τις υπόλοιπες γραμμές**:
   ```text
   pick a1b2c3d SCRUM-22: Write down jira and github processes
   f e4f5g6h fix typo
   f i7j8k9l update docs
   f m1n2o3p minor cleanup
   f q4r5s6t final adjustments
   ```
5. Αποθηκεύουμε και κλείνουμε τον editor:
   * **Αν άνοιξε το `nano`:** Πατάμε `Ctrl + X`, μετά πατάμε `Y` (για επιβεβαίωση) και τέλος `Enter`.
   * **Αν άνοιξε το `vim`:** Πατάμε `Esc`, γράφουμε `:wq` και πατάμε `Enter`.
6. Ενημερώνουμε το branch στο GitHub. Επειδή αλλάξαμε το ιστορικό των commits, χρειάζεται force push:
   ```bash
   git push --force-with-lease
   ```
   *(Εναλλακτικά `git push -f`, αλλά το `--force-with-lease` είναι πιο ασφαλές. ΠΡΟΣΟΧΗ: Μόνο στο δικό μας branch, ΠΟΤΕ στο `main`!)*
7. Πλέον το branch είναι έτοιμο και στέλνουμε το Story για **Review** στο Jira (βλ. Οδηγό Jira).

---

## 5. Διαδικασία Code Review (Reviewer)

Όταν ένα μέλος της ομάδας αναλάβει να κάνει review σε ένα Story (και συμπληρώσει το πεδίο **Reviewer** στο Jira), κατεβάζει τον κώδικα τοπικά για να τον ελέγξει.

### 5.1. Λήψη Κώδικα & Έλεγχοι Προϋποθέσεων

1. Κατεβάζουμε τις τελευταίες ενημερώσεις από το GitHub και μεταβαίνουμε στο branch του Story:
   ```bash
   git fetch
   git checkout <<JIRA-STORY>>
   ```
   *Παράδειγμα:*
   ```bash
   git fetch
   git checkout SCRUM-22
   ```
2. Συγχρονίζουμε το τοπικό branch ακριβώς με την έκδοση που υπάρχει στο GitHub:
   ```bash
   git fetch && git reset --hard origin/SCRUM-22
   ```
   *(Προσοχή: Το `git reset --hard` διαγράφει τυχόν τοπικές μη αποθηκευμένες αλλαγές σε αυτό το branch — χρησιμοποιείται για να έχουμε καθαρό αντίγραφο του κώδικα του author.)*
3. **Υποχρεωτικός έλεγχος 1 commit:** Ελέγχουμε ότι υπάρχει **ακριβώς ένα (1)** commit πάνω από το `origin/main` (πατάμε `q` για έξοδο):
   ```bash
   git log --oneline --graph --decorate
   ```
   *Αν εμφανίζονται περισσότερα από 1 commits, **σταματάμε και επικοινωνούμε με τον author** για να κάνει squash.*
4. Ελέγχουμε αν το branch εφαρμόζεται καθαρά πάνω στο πιο πρόσφατο `main`:
   ```bash
   git fetch && git rebase origin/main
   ```
   *(Αν προκύψουν conflicts, τρέχουμε `git rebase --abort` και ενημερώνουμε τον author να τα λύσει.)*
5. Πραγματοποιούμε τον έλεγχο του κώδικα (code review).

### 5.2. Ολοκλήρωση του Review

* **Αν το review ΠΕΡΑΣΕΙ (Passed):**
  1. Στη σελίδα του Pull Request στο GitHub, πατάμε **Ready for review** (ώστε να βγει από κατάσταση Draft) και το εγκρίνουμε (**Files changed → Review changes → Approve**).
  2. Στο Jira: καταγράφουμε τον χρόνο μας (**Log Time**), αφήνουμε σχετικό σχόλιο και μετακινούμε το Story στη στήλη **Review OK**.

* **Αν το review ΑΠΟΤΥΧΕΙ (Failed / Χρειάζονται αλλαγές):**
  1. Στη σελίδα του Pull Request στο GitHub, πηγαίνουμε στην καρτέλα **Files changed**.
  2. Επιλέγουμε τη γραμμή (ή τις γραμμές) όπου υπάρχει το πρόβλημα, γράφουμε το σχόλιό μας και πατάμε **Add single comment** (ή **Start a review → Request changes**).
  3. Μόλις προσθέσουμε όλα τα σχόλια, πηγαίνουμε στο Jira: καταγράφουμε τον χρόνο μας (**Log Time**), προσθέτουμε σχετικό σχόλιο και μετακινούμε το Story πίσω στη στήλη **To Do**.

---

## 6. Τελικό Merge στο `main` (Release Manager / Project Manager)

> **ΠΡΟΣΟΧΗ — Κρίσιμη Διαδικασία**
>
> Αυτό το βήμα ενσωματώνει κώδικα απευθείας στο `main` (Production). **Αν δεν είστε απόλυτα εξοικειωμένοι με τη διαδικασία, ΜΗΝ την εκτελέσετε μόνοι σας — επικοινωνήστε με τον Project Manager για να το αναλάβει.**

> **Γιατί κάνουμε rebase πάνω στο `origin/main` και merge με `--ff-only`;**
> Το `rebase` εξασφαλίζει ότι ο κώδικας του Story έχει ενσωματώσει όλες τις αλλαγές που μπήκαν στο `main` στο μεσοδιάστημα. Το `--ff-only` (fast-forward only) λειτουργεί ως δικλείδα ασφαλείας: επιτρέπει το merge **μόνο** αν το ιστορικό είναι απόλυτα καθαρό και γραμμικό, αποτρέποντας τυχαία merge commits.

### Βήματα για Merge στο `main`

1. Ενημερώνουμε το τοπικό `main`:
   ```bash
   git checkout main
   git pull
   ```
2. Μεταβαίνουμε στο branch του Story και το συγχρονίζουμε ακριβώς με το GitHub:
   ```bash
   git fetch
   git checkout SCRUM-22
   git fetch && git reset --hard origin/SCRUM-22
   ```
3. **Υποχρεωτικός έλεγχος 1 commit** (ελέγχουμε ότι υπάρχει μόνο 1 commit πάνω από το `origin/main` και πατάμε `q` για έξοδο):
   ```bash
   git log --oneline --graph --decorate
   ```
   *Αν δεν υπάρχει ακριβώς 1 commit, **σταματάμε και επικοινωνούμε με τον author**.*
4. Κάνουμε rebase πάνω στο τελευταίο `origin/main`:
   ```bash
   git fetch && git rebase origin/main
   ```
5. Επιστρέφουμε στο `main`, ενσωματώνουμε το Story και ανεβάζουμε στον server:
   ```bash
   git checkout main
   git merge --ff-only SCRUM-22
   git push
   ```
   *(Μόλις γίνει το `git push`, το GitHub θα κλείσει αυτόματα το Pull Request ως **Merged**. Αφού γίνει deploy και έλεγχος στον production server, μετακινούμε το Story στο **Done** στο Jira.)*

---

## 7. Γρήγορη Σύνοψη Εντολών (Cheat Sheet)

| Στάδιο | Βασικές Εντολές |
| :--- | :--- |
| **Νέο Story** | `git checkout main && git pull && git checkout -b SCRUM-XX` |
| **Αποθήκευση & Push** | `git status` → `git add .` → `git commit -m "SCRUM-XX: Title"` → `git push -u origin SCRUM-XX` |
| **Έλεγχος ιστορικού / commits** | `git log --oneline --graph --decorate` *(πατάμε `q` για έξοδο)* |
| **Squash (π.χ. 5 commits)** | `git rebase -i HEAD~5` *(αλλαγή σε `f` εκτός από το 1ο)* → `git push --force-with-lease` |
| **Προετοιμασία Review** | `git fetch && git checkout SCRUM-XX && git reset --hard origin/SCRUM-XX && git rebase origin/main` |
| **Τελικό Merge (μόνο από υπεύθυνο)** | `git checkout main && git pull` → rebase branch → `git checkout main && git merge --ff-only SCRUM-XX && git push` |