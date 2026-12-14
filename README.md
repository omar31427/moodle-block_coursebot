# DEMO
![DEMO](docs/demo.gif)

FULL VIDEO @ https://youtu.be/RvQD3deRC7c
# Course Assistant block for Moodle (block_coursebot)

A Moodle block that adds an AI assistant to a course. Students ask questions about the course and get answers **only from that course's material**, with the sources shown under each answer, in English, Hebrew or Arabic. If the answer isn't in the material, the assistant says it doesn't know instead of guessing. Teachers get a **Sync** button: after adding, changing, hiding or deleting course files, one click brings the assistant up to date.

The answers come from a separate RAG service: [rag-service](https://github.com/omar31427/rag-service).

![Chat in English](docs/chat-en.png)
![Chat in Hebrew](docs/chat-he.png)
![Chat in Arabic](docs/chat-ar.png)

## Features

- **A chat box inside each course.** Every course has its own assistant, which only knows that course's material.
- **Sources under every answer:** file name and page. Only the sources the answer actually used are shown.
- **English, Hebrew and Arabic** questions and answers, with right-to-left text displayed correctly, and a Hebrew interface (`lang/he`).
- **Teacher sync.** One click sends the course's files to the assistant. Only new or changed files are processed; hidden or deleted files are removed.
- **A sync summary** after each sync, for example "1 updated, 3 unchanged, 1 removed, 0 failed", with a line per file.

## How it works

**Asking a question:** the block's JavaScript calls the external function `block_coursebot_ask` through Moodle's AJAX layer. The PHP side checks the user's permissions in that course, calls the RAG service's `/ask` endpoint with the service API key, and returns the answer and its sources to the browser.

**Syncing:** the Sync button posts to `sync.php`, which lists the course's visible File activities (PDF and TXT), sends each file to the service's `/ingest` endpoint (unchanged files are skipped there by hash), then sends the full list of current files to `/sync-manifest`, so the service removes anything no longer in the course.

![Sync results](docs/sync.png)

## Security

- **Capabilities:** `block/coursebot:ask` for enrolled students and teachers; `block/coursebot:sync` only for editing teachers and managers.
- **Course access is checked on every request:** `validate_context` in the external function and `require_login($course)` in `sync.php`, so a user can't ask about, or sync, a course they're not part of, even by calling the API directly.
- **CSRF protection:** the sync button sends a POST with Moodle's `sesskey`, checked with `require_sesskey()`.
- **The service API key never reaches the browser.** It's stored in the plugin settings and only used by PHP on the server.
- **XSS:** answers and sources are inserted into the page with `textContent` (never as HTML); file names on the sync page are escaped with `s()`.
- **Input limits:** questions are trimmed and limited to 1000 characters, in the browser and again on the server.
- **Hidden files are never indexed**, so students can't get answers from material the teacher hid.
- **SSRF:** requests to the service go through Moodle's `\curl` class, which respects Moodle's HTTP security settings (blocked hosts, allowed ports).

## Requirements and installation

Tested on **Moodle 5.3**. The [rag-service](https://github.com/omar31427/rag-service) must be running and reachable from the Moodle server.

1. **Copy the plugin** into Moodle's blocks folder as `coursebot` (in Moodle 5.1 and later: `public/blocks/coursebot`).
2. **Install it:** visit *Site administration → Notifications*, or run:
   ```bash
   php admin/cli/upgrade.php --non-interactive
   ```
3. **Configure it:** *Site administration → Plugins → Blocks → Course Assistant*:
   - **Service URL:** the address of the RAG service, e.g. `http://rag.internal:8001` (with moodle-docker on a laptop: `http://host.docker.internal:8001`);
   - **Service API key:** the same value as `SERVICE_API_KEY` in the service's `.env`.
4. **Allow Moodle to reach the service:** *Site administration → General → Security → HTTP security*:
   - if the service runs on a private network address, it's blocked by **cURL blocked hosts list** by default. Allow only that address; don't remove the whole private ranges in production;
   - add the service's port (e.g. `8001`) to **cURL allowed ports list**.
5. **Add the block to a course:** turn on edit mode in the course, *Add a block → Course Assistant*.
6. **Teachers:** add File activities (PDF or TXT) to the course, then click **Sync course material** in the block.

The built JavaScript (`amd/build`) is included, so no build step is needed. After changing `amd/src/chat.js`, rebuild with `npx grunt amd` from the plugin folder.

## Testing

19 end-to-end tests run through the Moodle interface (answers in three languages, multi-part questions, out-of-scope questions, prompt injection, access control, service failures and sync behaviour) are listed with their results in [TESTING.md](TESTING.md). Retrieval quality is measured separately in the rag-service evaluation.

## Limitations and next steps

- **Mixed right-to-left and English text** (e.g. Hebrew answers full of Python keywords) is readable, but still not perfect in a narrow sidebar block.
- **Sync runs inside the web request.** For courses with many files it should become a Moodle ad-hoc (background) task, with a notification to the teacher when it's done. A reload of the results page currently repeats the sync (Post/Redirect/Get would fix that).
- **Only File activities are synced.** Pages, Folders and Books are natural next steps.
- **No per-student availability rules.** Hidden files are excluded, but rules like "available from a date" or "only for group A" aren't applied to answers.
- **Two files with the same name** in one course would overwrite each other in the service.
- **Automated tests:** PHPUnit tests for the external function's permission checks.
- **Cross-course assistant:** an assistant that answers from all the courses a student is enrolled in, useful when courses build on each other (with the same permission checks applied per course).