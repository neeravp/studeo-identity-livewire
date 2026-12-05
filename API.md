# API

What a user of identity-livewire can call or extend. Behaviour is specified in [SPEC.md](SPEC.md).

## Table of Contents

<!-- generated:contents -->
- [1. Public classes](#1-public-classes)
- [2. Extension points](#2-extension-points)
<!-- /generated:contents -->

## 1. Public classes

All classes are in the namespace `Studeo\IdentityLivewire`.

| Class | Purpose |
| --- | --- |
| `IdentityLivewireServiceProvider` | Registers the configuration, the views, the translations, the routes of the screens, the persistent middleware of Livewire, the install command and, in `local` and `testing`, the gallery. |
| `ScreenComponents` | The one list of the screens that the package provides: `all()` returns the component class of each screen by its key in `Studeo\Identity\Screens`. |
| `Livewire\Screen` | The base class of every screen. A screen names its view with `screenView()` and its data with `screenData()`; it never names a layout. |
| `Livewire\AccountScreen` | The base class of the screens of a signed-in user: `user()` and the toasts of `RaisesToasts`. |
| `Livewire\ConfiguredLayout` | The attribute that shows a screen in the layout named by the key `layout`. `Screen` carries it. |
| `Livewire\ScreenTitle` | The attribute that gives a screen the key of its title in a language file. |
| `Livewire\Throttled` | The attribute of a method that takes the attempt of a named limiter of Identity before it runs, and empties the properties it names when the limiter refuses. A lifecycle hook (the hook that runs when a property is set) is not a call of the browser and does not read the attribute: it calls `Throttled::attempt($component, $limit, $clears)`, which gives the same refusal and tells whether the method may run. |
| `Livewire\RequiresConfirmation` | The attribute of one method that changes something: it refuses the call with the status 423 when the confirmation of the password has run out, before the method runs. Put it before `Throttled`, so that a call that is stopped takes no attempt. `RequiresConfirmation::ensure()` is the check that the trait below uses too. |
| `Livewire\Concerns\RequiresPasswordConfirmation` | The trait of a sensitive screen: it refuses an update request with the status 423 when the confirmation of the password has run out. |
| `Livewire\Concerns\RaisesToasts` | The trait that raises a toast from an action of a screen. |
| `Livewire\SessionKeeper` | The component that renews the session; the shell holds one. |
| `Livewire\UpdateOrigin` | The resolver that names the page an update request came from, registered with `Identity::resolveRestrictedRouteUsing`. |
| `Http\Exceptions\RenderSuspension` | The renderer that the provider adds to the handler of the framework (when it is `Illuminate\Foundation\Exceptions\Handler`): it takes the 403 with the message "Your account is suspended." for a request that asks for a page and shows a page of the package, in the layout named by the key `layout`, with the status 403. A request that asks for JSON, an update request of Livewire and every other exception are left to the handler of the host; a renderer of the host registered before it wins. |
| `Console\InstallCommand` | The command `identity-livewire:install`. |

The screens themselves (`Login`, `Register`, `ForgotPassword`, `ResetPassword`, `VerifyEmail`, `ConfirmPassword`, `TwoFactorChallenge`, `Profile`, `Username`, `Email`, `Password`, `Sessions`, `Deletion`, `TwoFactor`, `Passkeys`, `AdminUsers`, `AdminUserCreate`, `AdminUserShow`, `AdminRoles`, `AdminRoleShow`, `AdminRoleCreate`, `AdminRoleEdit`, `UserRoles` and `OwnerHandover`, in `Livewire\`) are listed with their keys in [SPEC.md](SPEC.md).

## 2. Extension points

- **The layout.** Set the key `layout` to a view of your own (see Section 3 of [SPEC.md](SPEC.md)). The view receives the screen in `$slot`.
- **The words.** Publish or override the language files of the namespace `identity-livewire` (`account`, `admin`, `confirm`, `forgot`, `login`, `passkey`, `password`, `register`, `reset`, `roles`, `suspended`, `two-factor` and `verify`) in your application's `lang/vendor/identity-livewire` folder.
- **The look.** The look is that of `studeo/blade-ui`: set its seven colours in your stylesheet and the other colours are derived from them.
