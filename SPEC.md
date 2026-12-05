# Specification

The observable contract. Where this and the code disagree, the code is right and this document is wrong.

## 1. Behaviour

### Screens

The package provides the components of these screens of the contract `Studeo\Identity\Screens`, by the key of the screen. A screen that is not in the list is not registered, and Identity's links to it keep working as the contract says.

<!-- generated:screens -->
| Screen | Component |
| --- | --- |
| `account.deletion.show` | `Deletion` |
| `account.email.edit` | `Email` |
| `account.passkeys.index` | `Passkeys` |
| `account.password.edit` | `Password` |
| `account.profile.edit` | `Profile` |
| `account.sessions.index` | `Sessions` |
| `account.two-factor.show` | `TwoFactor` |
| `account.username.edit` | `Username` |
| `admin.roles.create` | `AdminRoleCreate` |
| `admin.roles.edit` | `AdminRoleEdit` |
| `admin.roles.index` | `AdminRoles` |
| `admin.roles.show` | `AdminRoleShow` |
| `admin.users.create` | `AdminUserCreate` |
| `admin.users.index` | `AdminUsers` |
| `admin.users.show` | `AdminUserShow` |
| `login` | `Login` |
| `owner.handover.show` | `OwnerHandover` |
| `password.confirm` | `ConfirmPassword` |
| `password.request` | `ForgotPassword` |
| `password.reset` | `ResetPassword` |
| `register` | `Register` |
| `two-factor.login` | `TwoFactorChallenge` |
| `users.roles.edit` | `UserRoles` |
| `verification.notice` | `VerifyEmail` |
<!-- /generated:screens -->

The path, the route name and the middleware of a screen come from `Studeo\Identity\Screens`; the package writes none of them. Every screen has a title from its language file and is shown in the configured layout (Section 3).

### Guest screens

The screens of sign-in, registration, password recovery, the confirmation of the password, the code of the second factor and the verification of the email address are drawn with the components of `studeo/blade-ui`. Their forms are ordinary posts to the routes of Identity, which process the credentials and answer with a redirect or show the errors from the session on the same screen again. A small script enhances the forms (the errors are also listed in a summary that takes the focus). The registration screen shows the rules of the password and checks them as the user types, from the rule sets of Identity.

### The account

The account screens need a signed-in user. They are shown in a shell that holds a header with the name of the application and a menu of the avatar, a navigation of the account screens, the screen itself, a dialog that asks for the password in place and the keeper of the session. The navigation and the menu list only the screens that are available, and mark the current one. The screens change the account through Livewire actions that call the Actions of Identity, so the rules and the effects are those of Identity.

- **The menu of the avatar** is a button that shows the picture of the user (or the initials of the first and the last word of the name) and opens a list with the name and Sign out. On a window narrower than the medium width the list is a sheet as wide as the window with the links of the account in it, and the page below the header is blurred.
- **Sign out** is a plain post to the logout route of Fortify.
- **Messages** after an action are toasts.
- **The picture** is shown only from an address that may be used (a relative address, `http` or `https`); an address that may not be used leaves the initials. The menu shows the picture that Identity keeps, with its set of sizes.

### The picture on the profile screen

The profile screen has no field for the address of a picture. The user chooses a picture, places it in a square of the size that Identity names (the store tells the size and the largest file it accepts) and sends it: the cropped picture is sent as soon as it is made, Identity re-encodes and keeps it, a toast says so, and the picture in the screen and in the menu changes. A button removes the picture, and the files go with it. A file that Identity refuses is explained under the crop and nothing changes. While the picture is on its way the control shows its progress and cannot be sent twice. Setting and removing the picture take an attempt of the limiter of the account, as the save of the profile does, and a refused attempt changes nothing and says how long to wait. The picture is set and removed at once; the button that saves the profile does not wait for them.

### Administration

The Owner (the holder of the owner role) and a Global Admin (a holder of a role of the tier `global_admin`) see a link to the users and a link to the roles in the navigation and in the menu of the avatar, under their own heading, and only when the application has the screen. The screens are shown in the same shell. A Domain Admin has no link: they reach `users.roles.edit` by an address that the domain package gives. What a tier may not do is not shown to it at all: no button, no link, no field, no option of a select; Identity decides again at every request and refuses what a forged request asks for.

- **The users** (`admin.users.index`) is a striped table with the name and the address, the status and whether an invitation is pending, the roles and the date of creation, and an action for each row. The page, the number of rows, the order, the filters (status, invitation, role) and the search are in the address, so that a link is a view and the back button works; the search and the filters are an ordinary form that reads the address again. A value of the address that Identity refuses (an unknown status, an order that does not exist) gives the list without it, and a page beyond the last gives the last page. On a narrow window the table keeps its columns and scrolls sideways inside its card, so that the page itself does not scroll sideways and the actions of a row can always be reached. The size of a page is chosen with a select under the table, which submits the same form as the search and the filters, so that they are kept and the list starts again at the first page.
- **Resend the invitation** is offered only for a user whose invitation is pending and who is not suspended. It asks for the password, sends a new invitation and says so.
- **Create a user** (`admin.users.create`) takes a name, an address and the roles that Identity offers to this actor (never the owner role); the address is checked as the user types, with the rules that save it. It asks for the password, makes the account, mails the invitation and leaves for the screen that Identity names after a creation (`Screens::then`: the list of users), and for the list when the application lacks that screen. A refusal of Identity (the owner role, a role that no longer exists, invitations that are off) is shown in an alert, and the errors of the rules at their fields.
- **A user** (`admin.users.show`) shows the name, the address, the status, the roles and the date of creation, and offers what Identity says this actor may do to this user: suspend (with a reason that is optional), reinstate, change the address and delete; a button that Identity does not allow is not there, and another Owner, or the actor themself, has none. A button "Change roles" leads to `users.roles.edit`, right after the details, only when Identity lets this actor change the roles of this user. A section with a button that leads to the hand-over is shown to the Owner only. Suspending, reinstating and deleting take an attempt of the limiter `admin` and the change of the address one of the limiter `sensitive`, and every one asks for the password first. The reason is shown to the user in the email and may have 500 characters. Deleting asks in a dialog that holds the optional reason and a button to cancel; the user is gone afterwards and the screen leaves for the list. Changing the address ends the sessions of the user, asks them to verify the new address, tells both addresses and shows the change in the history under the form (the earlier address, the new one and the time). The rules of the address and of the reason are shown at their fields; anything else that Identity refuses (a user who is already suspended, a role that cannot be left) is a message and nothing changes. A user who is not there is a 404, also for an update of a page that is already open.
- **The hand-over** (`owner.handover.show`) is for the Owner only (a Global Admin is refused with 403). It gives the owner role to another user and takes it from the Owner who hands it over. It has no link in the navigation: the page of a user who can receive the role (an active user with a verified address who is not an Owner) has a section with a button that leads to it with that user chosen (`?user=` in the address). Without a user in the address the screen lists the active users who can receive the role, the first hundred, with a search to narrow them and a hint when the list is cut. A user of the address is offered even when the list does not hold them, if they can receive the role; an address that names nobody, or somebody who cannot receive it, chooses nothing, and Identity decides again when the role is handed over. It needs the tick that the Owner understands that they stop being the Owner, asks for the password and takes an attempt of the limiter `admin`. Afterwards the screen leaves for the profile of the user, who is no Owner any more: the next request of a page that is still open is refused.
- **The roles** (`admin.roles.index`) are a table that grows with their number: up to `roles_search_above` roles (ten by default) a plain table, over it a search (name, slug and description), the order (name, slug, tier) and a filter by tier, over `roles_paginate_above` roles (twenty-five by default, and the size of a page) the pages too. A setting of the address that does not apply to the number of roles, or that is not one (an order that does not exist, a tier that is not one), is ignored. A row has the name with a badge for the owner role, the slug, the tier, the domain, the number of holders and a link to the page of the role.
- **A role** (`admin.roles.show`) is read only: the details, the tier and the domain, the number of holders and the abilities. Edit and Delete are drawn only to an actor who may define that role (the Owner for every role but the owner role, a Global Admin for the tiers `ordinary` and `domain_admin`); the owner role, and a role of a tier above a Global Admin, have neither, and an update that a forged call sends for such a role is refused with 403. Delete is a dialog; it asks for the password and takes an attempt of the limiter `admin`, a refusal of Identity (a role that is held, the default role) is a danger toast with the text of Identity and nothing changes, and after a delete the screen leaves for the list.
- **Create a role** (`admin.roles.create`) takes a name, a slug that is checked as the user types (free, taken, reserved or not valid), a description, a tier and a domain. The select of tiers offers only the tiers that the actor may define; the domain field is drawn only for the tiers that take one (`domain_admin`, where it is required, and `ordinary`, where it is optional) and offers the domains of the abilities that Identity lists. It asks for the password, takes an attempt of the limiter `admin` and leaves for the page of the new role. The rules of a field are shown at the field, any other refusal as a danger toast.
- **Edit a role** (`admin.roles.edit`) has two forms: the details (name, description, tier, domain) and the abilities (one checkbox for each ability; only the abilities of the domain of the role when it has one). Each form asks for the password, takes an attempt of the limiter `admin` and leaves for the page of the role. The page answers 403 for an actor who may not define the role (the owner role included, which has only its read only page), on the first load and on every update of a page that is open; an ability that the list does not hold is an error at the field and nothing changes. Only the abilities that Identity lists are offered: an ability that a role has mapped and that is no longer listed (a package that registered it was removed) is not shown, starts unticked, and the next save of the abilities drops it.
- **The roles of a user** (`users.roles.edit`) names the user and shows one checkbox for each role that Identity says this actor may give, the roles that the user holds ticked; roles that the user holds and the actor may not change are named and have no checkbox. Saving takes away the offered roles that were not ticked and gives the ones that were, all or nothing, with the password asked first and an attempt of the limiter `admin`. A role that the list does not hold is an error at the field and nothing changes. The owner role is never offered and never taken away; the Owner may change their own roles. The page is for every signed-in user whom the Gate of Identity lets change the roles of that user (a Domain Admin sees the ordinary roles of their domain), and refuses the others with 403.
- **What an actor may do** is decided again by Identity at every request: an Owner or Global Admin who is suspended, or who loses the role or the tier, while a page is open is refused on the next request and nothing is done. A restricted account uses only the screen that the restriction allows.

### Sensitive actions

An account screen that needs the confirmation of the password (two-factor authentication, passkeys, deletion) asks for it when the page is first loaded, through the route of the contract. A sensitive request that arrives after the confirmation has run out is refused with the status 423, and the shell opens the dialog that asks for the password in place and runs the stopped actions again when it is confirmed.

A screen can also ask for the confirmation for one action only: the actions that change something (resend an invitation, create a user) ask, and the actions that only read (a page, a filter, a live check) do not. The check is the same, and the confirmation is asked before the limiter takes an attempt, so that an action that is stopped and run again costs one attempt.

### Limits

An action of a screen takes the attempt of the limiter that Identity names for the same action, because an update request of Livewire does not pass the route that Identity throttles. When the limiter refuses, the action does not run, the user sees a message with the seconds to wait, and the fields that hold a password are emptied; everything else that the user typed stays.

### Restricted accounts

A restricted account (a password that must change, a second factor that is required) is judged by the page that an update request came from, so that the screen it is sent to can work. The page is read from the snapshots of the components, whose checksums must be genuine and which must all come from the same page; anything else gives no page and the route of the request counts.

### The session

The shell keeps the session of a signed-in user: an active user makes a request before the session ends, and an idle user is warned a short time before the end (two minutes, or a third of a short lifetime) in a dialog whose button keeps them signed in; at the end the user is sent to the sign-in. The times come from the lifetime of the session.

### Installation

`php artisan identity-livewire:install` sets the application up: it names the Identity redirect routes that point at screens of this package, offers to publish the configuration, prints the lines that the stylesheet and the script of the application must hold, explains what a Content Security Policy needs (`Vite::useCspNonce()`, `csp_safe` in `config/livewire.php`, a nonce on every inline style or script of the application) and offers to run `npm install`. A file of the application that exists is never rewritten: the lines to add are printed. Asked without interaction, it asks nothing and answers no.

### The gallery

In the `local` and `testing` environments only, `/identity-livewire-gallery` lists every screen of the contract and whether the package provides it; a provided screen links to the real screen at its real route.

## 2. Errors

| Condition | What happens |
| --- | --- |
| `identity-livewire:install` in the `production` environment | It prints `identity-livewire:install does not run in the production environment.` and exits with status 1. |
| `npm install` fails or runs longer than ten minutes | It prints `npm install failed; run it yourself.` or `npm install timed out; run it yourself.` and exits with status 1. |
| A sensitive request after the confirmation of the password has run out | The request is refused with the status 423 and the message `Password confirmation required.`; the shell asks for the password in place. |
| An action of the administrator is refused by the limiter `admin` | The action does not run; the user is told how many seconds to wait. |
| An actor who is suspended or who has lost the role or the tier uses a page that was open | The request is refused with the status 403 and nothing is done. |
| A user who is suspended while signed in asks for a page | Identity ends the session and answers 403 "Your account is suspended."; the package shows a page with that message, a line that says the user was signed out and a link to the sign-in (only when the application has that route), in the layout of the key `layout`, with the status 403. A request that asks for JSON gets the plain 403 with the message, and so does an update request of a page that was open. |
| An action of a screen is refused by its limiter | The action does not run; the user is told how many seconds to wait. |
| A restricted account uses a screen that its restriction does not allow | Identity redirects it to the screen of its restriction. |

## 3. Configuration

The configuration is published with `php artisan vendor:publish --tag=identity-livewire-config`.

<!-- generated:config-keys -->
| Config Key | Type | Default |
| --- | --- | --- |
| `layout` | `string` | `'identity-livewire::layouts.app'` |
| `roles_search_above` | `int` | `10` |
| `roles_paginate_above` | `int` | `25` |
<!-- /generated:config-keys -->

- `roles_search_above` and `roles_paginate_above` are the two limits of the list of roles (see the roles in the administration); a value that is not a whole number of at least one gives the default.
- `layout` is the name of the view that every screen is shown in. The default layout loads `resources/css/app.css` and `resources/js/app.js` with `@vite`, the toast region and the assets of Livewire; a host with other entries or another shell names its own view here. The view receives the screen in `$slot` and, when the screen has a title, `$title`.
