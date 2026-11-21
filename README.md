# QuickTasks (block_quicktasks)

QuickTasks is a student-centered personal productivity and self-regulated learning block for Moodle. It provides learners with an autonomous space to organize their study tasks through a lightweight **Checklist** on the Dashboard and an interactive **Kanban Board** in full page.

Part of the **Quick Student Suite**:
1. **[QuickNote](https://moodle.org/plugins/local_quicknote)**: Active note-taking and knowledge capture.
2. **QuickCards**: Spaced repetition and flashcard memorization.
3. **QuickTasks**: Goal setting, task planning, and learning self-regulation.

---

## Features

- **Dashboard Checklist Widget**: Fast, lightweight to-do list with interactive checkboxes (AJAX) and inline task creation.
- **Full Kanban Board (`view.php`)**: Three-column visual workflow (*To Do*, *In Progress*, *Completed*) with native HTML5 drag-and-drop.
- **Course Context & Global Tasks**: Filter tasks by specific enrolled courses or manage general academic goals.
- **Priority Indicators**: Visual indicators for Low, Normal, and High priority tasks.
- **Privacy & GDPR Compliant**: Full implementation of the Moodle Privacy API (`core_privacy`) ensuring user data export and deletion.
- **Modern Architecture**: PSR-4 autoloading, Vanilla JS AMD modules (no jQuery), and Bootstrap 5 markup compatible with Moodle 4.4+ and 5.x.

---

## Installation

1. Place the folder `block_quicktasks` into your Moodle `blocks/` directory (or inside `meus-plugins/block_quicktasks` if using this dev environment).
2. Log in as an administrator and go to **Site administration > Notifications** to perform the database upgrade.
3. Add the block to the **Default Dashboard** (`Site administration > Appearance > Default Dashboard page`) so all students can immediately benefit from it.

---

## License

This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version.
