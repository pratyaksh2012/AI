# Marginal — a small Gemini chat app

## Setup (2 minutes)

1. **Get a free Gemini API key** — https://aistudio.google.com/apikey (Google account, no card needed).
2. **Copy the config file:**
   ```
   cp config.example.php config.php
   ```
3. **Paste your key** into `config.php`, replacing `your-key-here`.
4. **Run it:**
   ```
   php -S localhost:8000
   ```
5. Open `http://localhost:8000` in your browser.

Your key stays server-side in `generate.php` / `generate_image.php` — never sent to the browser — and `config.php` is gitignored.

## Features

- **Chat** with Gemini, markdown-formatted replies (bold, code blocks, lists)
- **Conversation history** — saved locally in your browser (nothing leaves your device except the API calls themselves), with new/rename/delete
- **Search your threads** (Pro)
- **Export any conversation** as a `.md` file (Pro)
- **Image generation** — a "Make image" mode next to chat (Legend)
- **Dark mode** (Legend)
- **Regenerate** the last reply
- **Copy** any AI reply to clipboard
- **Toast notifications** for background actions
- **Responsive** — collapsible sidebar on mobile, keyboard shortcuts (Enter to send, Shift+Enter for newline)

## About the "Pro" / "Legend" tiers

These are **free, cosmetic unlocks** built into the app for fun — click the tier badge in the sidebar to open them. There is no payment anywhere in this build; unlocking either tier just flips a flag in your browser's local storage. If you ever want to turn this into a real paid product, you'd need:

- A **billing-enabled** Gemini/Vertex AI key (the free tier's terms don't allow reselling access, and image generation costs real money per call)
- A payment processor (e.g. Razorpay, Stripe) and basic user accounts
- Pricing that actually covers your per-request costs

None of that is wired up here — this is the free, local version.

## Notes

- If you hit a `429` quota error on chat, you've exceeded Gemini's free-tier request limit — wait for the retry window shown in the error, or change the model in `generate.php` / `index.html` from `gemini-3.6-flash` to a lighter model with a higher free quota.
- Image generation (`generate_image.php`) uses a placeholder model name (`gemini-3.6-flash-image`) — check https://ai.google.dev/gemini-api/docs/models for whichever image-capable model your key currently has access to, and update the `$model` default in `generate_image.php` if needed.
