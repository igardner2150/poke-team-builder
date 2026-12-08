# Poké Team Builder — User Manual

**Authors:** Ian Gardner, Jaden Stokes

Poké Team Builder lets you draft a random team of six Pokémon, customize each one, and save your teams to an account. You can draft and customize without an account; you only need one to save.

**Website:** `http://<server address>/teambuilder/`

---

## Contents

1. [What you need](#1-what-you-need)
2. [The pages at a glance](#2-the-pages-at-a-glance)
3. [Choosing a game](#3-choosing-a-game)
4. [Drafting your team](#4-drafting-your-team)
5. [Customizing your team](#5-customizing-your-team)
6. [Accounts](#6-accounts)
7. [Saved teams](#7-saved-teams)
8. [Troubleshooting](#8-troubleshooting)
9. [Glossary](#9-glossary)

---

## 1. What you need

- A current web browser (Chrome, Edge, Firefox or Safari) with JavaScript turned on.
- An internet connection. Pokémon pictures load from GitHub, so they stay blank offline; everything else still works.
- An account only if you want to save teams.

## 2. The pages at a glance

The links at the top of every page are **New draft**, **Saved teams**, and **Log in** / **Sign up** (or your username and **Log out** once you are logged in).

| Page | What you do there |
|---|---|
| **Game select** (New draft) | Pick a game and start a draft |
| **Draft** | Pick 1 of 3 Pokémon, six times |
| **Customize team** | Set ability, item, nature, level, moves, IVs and EVs, then save |
| **Log in / Sign up** | Create an account or sign in |
| **Saved teams** | View, edit, copy or delete your teams |

The Draft and Customize pages update as you click; they never reload.

## 3. Choosing a game

1. Click **New draft**.
2. Under **Game**, choose one option:
   - **Pokémon Champions** — the Champions roster, including alternate forms. Mega Evolutions are not drafted directly; you get one by giving a Pokémon its Mega Stone when you customize.
   - **Generation I – IX** — every fully evolved Pokémon introduced up to that generation, including regional forms. For example, Generation III includes Pokémon from Generations I, II and III.
3. Optional: tick **Randomise abilities**. Each Pokémon you are offered then comes with one of its own abilities picked at random, and that ability stays locked for the life of the team.
4. Click **Start draft**.

If you already have a draft in progress, the page shows it with a **Resume draft** (or **Customize team**) button. Starting a new draft replaces the old one.

## 4. Drafting your team

Each round shows three Pokémon cards. Every card shows the Pokémon's picture, name, types, abilities (or its locked random ability), base stats and base stat total.

1. Read the three cards.
2. Click **Choose \<name\>** on the one you want. It moves into **Your team** on the right and three new Pokémon appear.
3. Repeat until all six slots are filled.
4. Click **Customize team**.

Rules of the draft:

- You cannot reroll or undo a pick.
- The same species is never offered twice, and never one you already have.
- Leaving the page is safe: your draft is kept until you start a new one or save the team. Click **New draft** → **Resume draft** to continue.
- **Change game** at the top goes back to the game select page.

## 5. Customizing your team

The left side lists your six Pokémon. Click one to edit it. A **!** next to a name means that Pokémon still needs attention (no moves yet, or EVs over the limit).

**Team name** — click the name at the top to change it (1–50 characters). Names must be different from your other saved teams.

For each Pokémon:

| Setting | How it works |
|---|---|
| **Ability** | Choose from the Pokémon's own abilities. Its effect is shown underneath. Locked if the team uses random abilities. |
| **Held item** | Only items this Pokémon can hold are listed. Items made for it (such as its Mega Stone) appear first under "Just for \<name\>". Choose "— none —" for no item. |
| **Nature** | Each nature raises one stat by 10% and lowers another by 10% (shown as +Atk −SpA, for example). Neutral natures change nothing. |
| **Level** | 1–100. Starts at 50. |
| **Moves** | Four dropdowns listing only moves this Pokémon can learn, with type, category and power. Details (accuracy, PP, priority, effect) show under each one. At least one move is required; the same move cannot be picked twice. |
| **IVs** | 0–31 per stat. **All IVs 31** sets them all to the maximum. |
| **EVs** | 0–252 per stat, 510 total. Use the slider or type a number. The counter shows how many EVs are left. **Clear EVs** sets them all to 0. |

The **Lv.** column of the stat table shows each final stat, updated as you type, including the nature's +10% / −10%.

**Saving:** click **Save team**.

- If something is wrong, a list of problems appears at the top of the page. Fix them and save again.
- If you are not logged in, you are sent to the log-in page. After you log in or sign up you come back to this page with all your changes kept — click **Save team** again.
- After saving, you see the finished team.

## 6. Accounts

**Sign up**

1. Click **Sign up**.
2. Enter a username (3–30 letters, numbers or underscores), your email, and a password (at least 8 characters) twice.
3. Click **Sign up**. You are logged in right away.

**Log in** — click **Log in**, enter your username *or* email and your password. After five wrong passwords in a row you must wait 30 seconds before trying again.

**Log out** — click **Log out** in the top bar. Logging out also clears any draft in progress.

Passwords are stored securely as a one-way hash; nobody, including the site's owners, can read your password.

## 7. Saved teams

Click **Saved teams** to see all your teams, newest first, with their game, date and the six Pokémon.

- **Open a team** — click its name. The team page shows each Pokémon's ability, item, nature, level, moves, IVs, EVs and final stats.
- **Pokémon Showdown export** — at the bottom of a team page, click **Copy**, then paste into Pokémon Showdown's teambuilder (Import from Text).
- **Edit** — change names, abilities, items, natures, moves, levels, IVs and EVs, then **Save team**. The six Pokémon themselves can't be changed; draft a new team for that.
- **Delete** — click **Delete** and confirm. This cannot be undone.

## 8. Troubleshooting

| Problem | What to do |
|---|---|
| Pokémon pictures are blank | Your connection can't reach GitHub. Everything else still works. |
| "Your session expired" | Reload the page and try again. This happens after the site has been left open a long time. |
| "Finish your draft first" | Go back to **Draft** and fill all six slots. |
| Save says "move(s) this Pokémon can't learn" | Choose a different move in that slot. |
| Save says EVs are over 510 | Lower some EVs until the counter is 0 or more. |
| "You already have a team with that name" | Change the team name. |
| Can't log in after several tries | Wait 30 seconds, then try again. |
| Draft disappeared | Logging out or saving a team clears the draft. Start a new one. |

## 9. Glossary

| Term | Meaning |
|---|---|
| **Ability** | A passive effect each Pokémon has, such as Intimidate. |
| **Base stats** | A species' built-in stats: HP, Attack, Defense, Special Attack, Special Defense, Speed. |
| **Base stat total (BST)** | All six base stats added together; a rough measure of strength. |
| **EVs (Effort Values)** | Points you add to stats: up to 252 in one stat, 510 in total. Every 4 EVs adds 1 stat point at level 100. |
| **IVs (Individual Values)** | A Pokémon's natural potential in each stat, 0–31. 31 is best. |
| **Held item** | An item the Pokémon carries into battle, such as Choice Scarf or a Mega Stone. |
| **Mega Evolution** | A stronger form some Pokémon take in battle while holding their Mega Stone. |
| **Nature** | Raises one stat by 10% and lowers another by 10%, or changes nothing (neutral). |
| **Pokémon Champions** | A Pokémon battle game with its own roster; the site's Champions option uses that roster. |
| **Showdown export** | A text format used by the Pokémon Showdown battle simulator to import teams. |
