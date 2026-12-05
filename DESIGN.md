# Design

Why identity-livewire is shaped as it is. The contract is in [SPEC.md](SPEC.md).

## The problem

Identity is headless: it processes credentials and holds roles and profiles, but it has no screens. An application that uses it needs the screens of sign-in, registration, recovery, two-factor codes, passkeys and the account, and wants them to look the same as the rest of its interface, to be safe by default and to need no code of its own.

## Principles

1. **Identity decides, this package shows.** The routes that process credentials, the rules, the limits and the paths and names of the screens belong to Identity. This package provides the components of the screens of Identity's contract and nothing else about the routes; a path, a route name or a middleware is never written here by hand.
2. **A screen names its view, never its layout.** Every screen extends one base class that reads the configured layout, so that an application replaces the shell in one place.
3. **A component that calls an action passes the same gates as the route does.** A Livewire update request is not the route that Identity throttles or guards, so a screen takes the attempt of the named limiter and checks the password confirmation itself.
4. **The interface is the kit.** The views use the components and the tokens of `studeo/blade-ui`; they write utility classes and read colours, radii and typefaces from the tokens, and they write no style of their own.
5. **No second Alpine, no inline expression.** The package never ships Alpine (Livewire starts its own); its script is a small file that registers named data, and a view names the data and a method.
6. **Nothing is taken from the request that the server must decide.** A role or a user key never comes from request input.

## Choices and the reasons

- **Forms post to Identity's routes.** The sign-in and the other credential forms are ordinary posts to the routes of Fortify and Passkeys that Identity keeps; the alternative, a Livewire action that calls Fortify, would have copied the limits and the redirects of those routes.
- **Class components with Blade views.** The alternative, single-file components, is not proven inside a package.
- **One configuration key for the layout.** A host with other Vite entries or another shell names its own view; the default layout loads the standard entries of a Laravel application.
- **The passkey client is the official one of Laravel.** The package does not write its own WebAuthn code.
- **The picture is sent at once and kept by Identity.** The browser crops to the size that the store names, so that the file is small, and the screen hands the upload to the Actions of Identity, which re-encode and keep it and remove the files of a replaced picture; the screen reads no configuration of the image package and writes no file itself. The alternative, a field for an address of a picture, stays possible in Identity but the screen no longer offers it.
- **A suspended user is shown a page, not the plain 403, except in an update.** The 403 can come from any route of the host, so the page is a renderer of the framework's handler and not a screen; it uses the layout key like a screen. A Livewire update request that meets it keeps the plain 403, because the client of Livewire would show the whole page in a frame of its own; the host's renderer registered earlier wins.
- **The account screens share a shell.** The shell holds the header, the menu of the avatar, the navigation, the dialog that asks for the password in place and the keeper of the session, so that a screen holds only its own content.
- **The page of a user shows what Identity allows and keeps nothing it could read again.** The user of the page is the route parameter in a locked property, so the client cannot point the page at another user; the buttons come from the flags that Identity gives with the user; every action asks for the confirmation and then takes its attempt; a refusal about the user is a message and a rule of a field stays at its field. The hand-over chooses its target from a list that the screen reads, never from a typed key, and the Action checks the target again.
- **A tier is shown only what it may do.** The screens of the roles draw an action, a link, a field or a select option only for an actor who may use it, and they learn who the actor is from what Identity returns (the roles the actor holds and the tier of each role); this decides only what is shown, and the Actions of Identity decide again, so a forged request is refused with a toast and nothing changes. A page that edits a role refuses an actor who may not define it with 403, on the first load and, through the hook `hydrate`, before an update of an open page runs.
- **The roles list grows with the number of roles, and a setting that does not apply is ignored.** Up to ten roles a plain table, over ten a search, the order and a filter by tier, over twenty-five the pages; the limits are two keys of the configuration (`roles_search_above`, `roles_paginate_above`), and the count is the number of roles that Identity lists. The domains of a role form come from the abilities that Identity lists, never typed; the roles of a user come from the list that Identity gives for the actor, never from the property alone, and the changes are all or nothing, the events of the Actions that assign and revoke a role are held back until the commit and are never told when the change is rolled back.
- **The administrator's screens use the same shell and read at every render.** The list is read from the Action at every render and kept in no property, and its settings are in the address, so a link is a view; what the address carries is not trusted. An action asks for the confirmation of the password and takes its attempt in that order, so that the dialog and the retry cost one attempt.

## Not goals

- It does not define routes, paths or route names of its own.
- It does not process credentials, send mail or hold users, roles or profiles.
- It does not bundle Alpine, Livewire or Tailwind.
- It is not a theme: the look is the look of `studeo/blade-ui`, set by the colours that the application chooses.
