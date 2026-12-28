{{--
    LOGIN PREVIEW: the redesigned login page at /login-preview (Auth\LoginPreviewController), reviewed here
    before it replaces the live login page (auth/newloginpage.blade.php, which is not changed).

    Fixes compared with the live page:
     - Real Google reCAPTCHA when GOOGLE_RECAPTCHA_KEY / GOOGLE_RECAPTCHA_SECRET are set (the live page shows
       a look-alike checkbox with Google's logo); a clear notice when they aren't.
     - Schools can type an email or a user ID (the live field only accepts an email).
     - "Forgot password?" opens the existing password reset page (the live links go nowhere).
     - Typed details are kept after a failed sign-in (the live script clears every field on load).
     - The role is not remembered per device unless "Remember me" was used, so a shared computer
       doesn't open on someone else's role; and the password is never pre-filled.
     - "Continue with Google" only shows for Trainers, the one role it works for here.
     - Each error shows once: field errors under their field, sign-in errors in one box above the form.
     - Calm, fast background (no animated blurs), respects "reduce motion", works without the
       Font Awesome beta CDN and jQuery, uses the dashboard's colours and font.
     - Screen readers hear the role choice, errors and the password show/hide state.
--}}
@php
    $selectedRole = old('login_by', $rememberedRole ?? 'School');
    $selectedRole = in_array($selectedRole, $roles, true) ? $selectedRole : $roles[0];
    $staffLoginId = old('email', in_array($rememberedRole, ['School', 'Trainer'], true) ? $rememberedLoginId : '');
    $parentLoginId = old('student_id', $rememberedRole === 'Parent' ? $rememberedLoginId : '');
    $signInError = $errors->first('login') ?: (session('status') === 'error' ? session('msg') : null);
    /*
     * Left-section content for each user type: it changes with the "I am a" dropdown. A role that isn't
     * listed here (e.g. one added later) shows the general text under 'default'.
     *
     * @var array<string, array{eyebrow: string, title: string, lead: string, points: array<int, array{0: string, 1: string}>}>
     */
    $brandContent = [
        'default' => [
            'eyebrow' => 'School health & fitness',
            'title' => "Every student's fitness, made clear.",
            'lead' => 'Fitness levels, BMI and progress for every class, in one place for schools, trainers and parents.',
            'points' => [['Fitness & health insights', 'for every class'], ['Holistic tracking', 'BMI and fitness levels through the year'], ['For schools, trainers & parents', '']],
        ],
        'School' => [
            'eyebrow' => 'For schools',
            'title' => "Every student's fitness, made clear.",
            'lead' => 'Class and school dashboards for fitness levels, BMI and progress through the year.',
            'points' => [['School dashboard', 'every class at a glance'], ['Fitness & BMI results', 'term by term'], ['Class toppers & insights', 'ready to share']],
        ],
        'Trainer' => [
            'eyebrow' => 'For trainers',
            'title' => 'Record tests. See every student improve.',
            'lead' => 'Enter fitness test results for your classes and follow how each student is progressing.',
            'points' => [['Fitness tests', 'quick results entry'], ['Student progress', 'level by level'], ['Log in with Google', 'for trainer accounts']],
        ],
        'Parent' => [
            'eyebrow' => 'For parents',
            'title' => "Follow your child's fitness journey.",
            'lead' => "See your child's fitness levels, BMI and progress, term by term.",
            'points' => [["Your child's results", 'fitness and BMI'], ['Progress over time', 'term by term'], ['Secure log-in', "with your child's user ID"]],
        ],
    ];
    $brand = $brandContent[$selectedRole] ?? $brandContent['default'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#292775">
    <title>GoForFit · Log in</title>
    @if ($recaptchaSiteKey)
    <script src="https://www.google.com/recaptcha/api.js?hl=en" async defer></script>
    @endif
    <style>
        /*
         * LOGIN PREVIEW, UI pass 4: split layout in the analytic dashboard's look (same font, Sequoia blue of
         * the dashboard side menu, the dashboard's borders, focus and navy selected state). No figures: the
         * blue side only carries the logo, one headline and a decorative running track in the logo colours.
         * Up to 980px: the blue side becomes a slim header above the form. Inputs use 16px text so iPhones
         * don't zoom in; the 304px reCAPTCHA box shrinks on tiny phones.
         */
        @font-face { font-family: "Analytics Roboto"; src: url("{{ asset('resources/fonts/Roboto-Regular.ttf') }}") format("truetype"); font-weight: 400; font-display: swap; }
        @font-face { font-family: "Analytics Roboto"; src: url("{{ asset('resources/fonts/Roboto-Medium.ttf') }}") format("truetype"); font-weight: 500; font-display: swap; }
        @font-face { font-family: "Analytics Roboto"; src: url("{{ asset('resources/fonts/Roboto-Bold.ttf') }}") format("truetype"); font-weight: 700; font-display: swap; }

        :root {
            /* From public/assets/css/analytic-dashboard.css */
            --brand-blue: #0a87cd;
            --brand-blue-deep: #066ea8;
            --brand-red: #e60a00;
            --brand-yellow: #ffcc00;
            --brand-green: #009d40;
            /* Text in GoForFit navy tones rather than black */
            --ink: #292775;
            --muted: #64638a;
            --border: #dfdeef;
            --inset: #f3f2fa;
            --selected: #292775;
            --shadow: 0 1px 3px rgb(10 135 205 / 8%), 0 10px 28px rgb(10 135 205 / 12%);
            --error: #c20800;
            --error-bg: #fdecea;
            --focus: rgb(255 128 0 / 28%);
            /* GoForFit logo colours, used on the form side */
            --logo-navy: #292775;
            --logo-navy-hover: #35339a;
            --logo-orange: #ff8000;
            --logo-orange-ink: #c25e00;
            --ribbon-height: 40px;
        }

        * { box-sizing: border-box; }

        html { min-width: 300px; -webkit-text-size-adjust: 100%; }

        body {
            margin: 0;
            color: var(--ink);
            font-family: "Analytics Roboto", Roboto, Arial, sans-serif;
            font-size: 14px;
            line-height: 1.5;
            background: #fff;
            -webkit-font-smoothing: antialiased;
        }

        /* Preview-only strip: remove with the preview. */
        /* Top bar: help contact on the left, GoForFit social accounts on the right */
        .top-bar {
            position: relative;
            display: flex;
            min-height: var(--ribbon-height);
            gap: 16px;
            align-items: center;
            justify-content: space-between;
            margin: 0;
            padding: 4px clamp(16px, 3vw, 40px);
            color: #dedcf5;
            font-size: 12.5px;
            letter-spacing: .02em;
            /* A deeper navy than the left section, so the strip reads as its own bar */
            background: #16153f;
        }

        /* A thin stripe of the 7 fitness level colours of the analytic dashboard (L1 to L7) */
        .top-bar::after {
            position: absolute;
            z-index: 1;
            right: 0;
            bottom: -3px;
            left: 0;
            height: 3px;
            background: linear-gradient(90deg,
                #e60a00 0 14.28%, #ff8000 14.28% 28.57%, #ffcc00 28.57% 42.85%, #0a87cd 42.85% 57.14%,
                #8584c4 57.14% 71.42%, #009d40 71.42% 85.71%, #00702e 85.71% 100%);
            content: "";
        }

        .top-bar-help { display: flex; min-width: 0; gap: 14px; align-items: center; }

        .top-bar a { color: #fff; text-decoration: none; }
        .top-bar a:hover { color: #ffb066; }
        .top-bar a:focus-visible { outline: 2px solid var(--logo-orange); outline-offset: 2px; border-radius: 4px; }

        .top-bar-mail { display: inline-flex; min-width: 0; gap: 7px; align-items: center; }
        .top-bar-mail svg { flex: 0 0 auto; width: 15px; height: 15px; color: var(--logo-orange); }
        .top-bar-mail span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        /* Phone and hours sit after the email, divided by a thin line */
        .top-bar-phone,
        .top-bar-hours { padding-left: 14px; border-left: 1px solid rgb(255 255 255 / 20%); }

        .top-bar-hours { display: inline-flex; gap: 7px; align-items: center; color: #c9c7ec; white-space: nowrap; }
        .top-bar-hours svg { flex: 0 0 auto; width: 14px; height: 14px; color: var(--logo-orange); }

        /* Preview only: remove with the preview */
        .top-bar-preview {
            flex: 0 0 auto;
            padding: 1px 9px;
            color: var(--logo-navy);
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            background: var(--logo-orange);
            border-radius: 999px;
        }

        .top-bar-social { display: flex; gap: 6px; align-items: center; margin: 0; padding: 0; list-style: none; }

        .top-bar-social a,
        .top-bar-social .is-pending {
            display: grid;
            width: 28px;
            height: 28px;
            place-items: center;
            color: #dedcf5;
            background: rgb(255 255 255 / 8%);
            border-radius: 50%;
            transition: background .15s ease, color .15s ease;
        }

        .top-bar-social a:hover { color: #fff; background: var(--logo-orange); }
        .top-bar-social .is-pending { opacity: .5; cursor: default; }
        .top-bar-social svg { width: 14px; height: 14px; }

        .login-shell {
            display: grid;
            min-height: calc(100vh - var(--ribbon-height));
            min-height: calc(100dvh - var(--ribbon-height));
            /* Two equal halves */
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        }

        /*
         * Desktop: the page is exactly one screen tall and never scrolls. On a screen too short for the
         * whole form, only the form side scrolls (the short-screen rules below make that rare).
         */
        @media (min-width: 981px) {
            html, body { height: 100%; overflow: hidden; }
            .login-shell { height: calc(100vh - var(--ribbon-height)); height: calc(100dvh - var(--ribbon-height)); min-height: 0; }
            .login-form-panel { min-height: 0; overflow-y: auto; }
        }

        /* ---------- Brand side ---------- */
        .brand-side {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 40px;
            padding: clamp(32px, 4.5vw, 64px) clamp(32px, 4.5vw, 64px) 84px;
            overflow: hidden;
            color: #fff;
            background:
                radial-gradient(circle at 0% 0%, rgb(255 255 255 / 12%), transparent 40%),
                /* GoForFit logo navy */
                linear-gradient(155deg, var(--logo-navy) 0%, #1c1a5a 100%);
            isolation: isolate;
        }

        .brand-logo { display: inline-block; align-self: flex-start; }
        .brand-logo img { display: block; width: 176px; height: auto; }

        .brand-copy { max-width: 470px; }

        /* Short fade when the text changes with the user type */
        .brand-copy.is-changing { animation: brandFade .35s ease; }

        @keyframes brandFade {
            from { opacity: 0; transform: translateY(6px); }
        }

        .brand-eyebrow {
            display: flex;
            gap: 10px;
            align-items: center;
            margin: 0 0 18px;
            color: #dedcf5;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .16em;
            text-transform: uppercase;
        }

        /* The four logo colours as a short rule */
        .brand-eyebrow::before {
            flex: 0 0 auto;
            width: 64px;
            height: 6px;
            border-radius: 3px;
            background: linear-gradient(90deg, var(--brand-red) 0 25%, var(--brand-yellow) 25% 50%, var(--brand-green) 50% 75%, #fff 75%);
            content: "";
        }

        .brand-copy h1 {
            margin: 0;
            font-size: clamp(26px, 2.5vw, 38px);
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: .01em;
        }

        .brand-lead {
            max-width: 440px;
            margin: 14px 0 0;
            color: #dedcf5;
            font-size: 16px;
            line-height: 1.6;
            letter-spacing: .02em;
        }

        /* Pills as on the live login page (no hover movement: they aren't buttons) */
        .brand-highlights {
            display: grid;
            gap: 10px;
            max-width: 440px;
            margin: 26px 0 0;
            padding: 0;
            list-style: none;
        }

        .brand-highlights li {
            display: flex;
            gap: 12px;
            align-items: center;
            padding: 11px 20px;
            color: #dedcf5;
            font-size: 14.5px;
            line-height: 1.35;
            letter-spacing: .02em;
            background: rgb(255 255 255 / 8%);
            border: 1px solid rgb(255 255 255 / 10%);
            border-radius: 60px;
            -webkit-backdrop-filter: blur(4px);
            backdrop-filter: blur(4px);
        }

        .brand-highlights strong { color: #fff; font-weight: 700; letter-spacing: 1px;}
        .brand-highlights svg { flex: 0 0 auto; width: 20px; height: 20px; color: var(--logo-orange); }

        .brand-tagline {
            display: flex;
            gap: 10px;
            align-items: center;
            max-width: 440px;
            margin: 0;
            padding-top: 16px;
            color: #c9c7ec;
            font-size: 14px;
            letter-spacing: .06em;
            border-top: 1px solid rgb(255 255 255 / 12%);
        }

        .brand-tagline svg { flex: 0 0 auto; width: 18px; height: 18px; color: #ffa64d; }

        /* Decoration only: a running track drawn in the logo colours, partly off the edge */
        .brand-track {
            position: absolute;
            z-index: -1;
            right: -200px;
            bottom: -180px;
            width: 520px;
            height: auto;
            opacity: .9;
            pointer-events: none;
        }

        /* ---------- Form side ---------- */
        .login-form-panel {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
            padding: 28px;
            /* Light tint of the GoForFit navy */
            background: #efeef8;
        }

        /* The form sits on a white card so the side doesn't feel empty */
        .login-form-inner {
            width: min(100%, 460px);
            padding: 30px 34px 28px;
            background: #fff;
            border: 1px solid #e2e1f0;
            border-radius: 18px;
            /* Layered navy shadow: a close one for the edge, a wide soft one for depth */
            box-shadow:
                0 1px 2px rgb(41 39 117 / 8%),
                0 6px 14px rgb(41 39 117 / 8%),
                0 24px 48px -6px rgb(41 39 117 / 22%);
        }


        .login-form-panel h3#loginTitle {
            margin: 0;
            color: var(--logo-navy);
            font-size: 26px;
            font-weight: 700;
            letter-spacing: -.01em;
        }

        .login-subtitle { margin: 4px 0 20px; color: var(--muted); font-size: 14px; }

        .login-alert {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            margin: 0 0 18px;
            padding: 11px 13px;
            color: var(--error);
            font-size: 13.5px;
            font-weight: 500;
            background: var(--error-bg);
            border: 1px solid #f6c7c3;
            border-radius: 10px;
        }

        .login-alert svg { flex: 0 0 auto; width: 18px; height: 18px; margin-top: 1px; }

        .login-notice {
            margin: 0 0 18px;
            padding: 10px 13px;
            color: #6f3700;
            font-size: 12.5px;
            background: #fff5cc;
            border: 1px solid #ffe28a;
            border-radius: 10px;
        }

        form { display: grid; gap: 16px; }

        fieldset { min-width: 0; margin: 0; padding: 0; border: 0; }

        legend, .field-label {
            display: block;
            margin-bottom: 6px;
            padding: 0;
            color: var(--ink);
            font-size: 13px;
            font-weight: 500;
        }

        .field-group[hidden] { display: none; }
        .field-group { display: grid; gap: 16px; }

        .field-input { position: relative; }

        .field-input > svg {
            position: absolute;
            top: 50%;
            left: 14px;
            width: 18px;
            height: 18px;
            color: #8a89a8;
            pointer-events: none;
            transform: translateY(-50%);
        }

        /* Fields and the "I am a" dropdown share one look. 15px text on desktop; 16px on phones (below). */
        .field-input input,
        .field-input select {
            width: 100%;
            min-height: 46px;
            padding: 0 14px 0 42px;
            color: var(--ink);
            font: inherit;
            font-size: 14px;
            font-weight: 400;
            background: #fff;
            border: 1px solid #d6d5ea;
            border-radius: 10px;
            transition: border-color .15s ease, box-shadow .15s ease;
            -webkit-appearance: none;
            appearance: none;
        }

        .field-input input::placeholder { color: #a3a2c0; font-size: 13.5px; font-weight: 400; letter-spacing: 0; }

        .field-input select {
            padding-right: 42px;
            cursor: pointer;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2377769a' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 14px center;
            background-size: 18px;
        }

        .field-input select:hover { border-color: #bdbbdc; }
        .field-input input:hover { border-color: #bdbbdc; }
        .field-input input.has-toggle { padding-right: 50px; }

        .field-input input:focus,
        .field-input select:focus {
            border-color: var(--logo-orange);
            outline: none;
            /* Thin, soft highlight around a field in use */
            box-shadow: 0 0 0 2px rgb(255 128 0 / 16%);
        }

        .field-input input[aria-invalid="true"] { border-color: var(--error); background: #fffafa; }

        .password-toggle {
            position: absolute;
            top: 50%;
            right: 5px;
            display: grid;
            width: 38px;
            height: 38px;
            place-items: center;
            padding: 0;
            color: #77769a;
            background: transparent;
            border: 0;
            border-radius: 8px;
            cursor: pointer;
            transform: translateY(-50%);
        }

        .password-toggle:hover { color: var(--ink); background: var(--inset); }
        .password-toggle:focus-visible { outline: 3px solid var(--focus); }
        .password-toggle svg { width: 18px; height: 18px; }
        .password-toggle .icon-hide { display: none; }
        .password-toggle[aria-pressed="true"] .icon-show { display: none; }
        .password-toggle[aria-pressed="true"] .icon-hide { display: block; }

        .field-error { margin: 6px 0 0; color: var(--error); font-size: 12.5px; font-weight: 500; }

        /* The reCAPTCHA widget is a fixed 304 × 78 box; this frame keeps it inside tiny screens. */
        /*
         * Invisible reCAPTCHA: no box in the form. Google's floating badge is hidden, which Google allows
         * when the "protected by reCAPTCHA" line with its Privacy and Terms links is shown in the form.
         */
        .grecaptcha-badge { visibility: hidden; }

        .recaptcha-terms {
            margin: -4px 0 0;
            color: var(--muted);
            font-size: 11.5px;
            line-height: 1.45;
            text-align: center;
        }

        .recaptcha-terms a { color: inherit; text-decoration: underline; text-underline-offset: 2px; }
        .recaptcha-terms a:hover { color: var(--logo-orange-ink); }

        .login-options {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            justify-content: space-between;
            font-size: 13.5px;
        }

        .remember {
            display: inline-flex;
            gap: 8px;
            align-items: center;
            min-height: 32px;
            cursor: pointer;
            user-select: none;
        }

        .remember input { width: 17px; height: 17px; margin: 0; accent-color: var(--logo-orange); }

        .login-link {
            display: inline-flex;
            min-height: 32px;
            align-items: center;
            color: var(--logo-orange-ink);
            font-weight: 500;
            text-decoration: none;
        }

        .login-link:hover { text-decoration: underline; }
        .login-link:focus-visible { outline: 3px solid var(--focus); border-radius: 4px; }

        .btn-signin {
            display: flex;
            min-height: 48px;
            gap: 10px;
            align-items: center;
            justify-content: center;
            color: #fff;
            font: inherit;
            font-size: 15px;
            font-weight: 700;
            background: var(--logo-navy);
            border: 0;
            border-radius: 10px;
            box-shadow: 0 6px 16px rgb(41 39 117 / 26%);
            cursor: pointer;
            transition: background .15s ease, box-shadow .15s ease;
        }

        .btn-signin:hover { background: var(--logo-navy-hover); box-shadow: 0 8px 20px rgb(41 39 117 / 32%); }
        .btn-signin:focus-visible { outline: 3px solid var(--focus); outline-offset: 2px; }
        .btn-signin svg { width: 18px; height: 18px; }
        .btn-signin[disabled] { cursor: progress; opacity: .75; }

        .login-divider {
            display: flex;
            gap: 12px;
            align-items: center;
            color: #8a89a8;
            font-size: 11px;
            letter-spacing: .08em;
        }

        .login-divider::before,
        .login-divider::after { flex: 1; height: 1px; background: var(--border); content: ""; }

        .btn-google {
            display: flex;
            min-height: 48px;
            gap: 10px;
            align-items: center;
            justify-content: center;
            color: #202124;
            font-weight: 500;
            text-decoration: none;
            background: #fff;
            border: 1px solid #d6d5ea;
            border-radius: 10px;
        }

        .btn-google:hover { background: var(--inset); }
        .btn-google:focus-visible { outline: 3px solid var(--focus); outline-offset: 2px; }
        .btn-google svg { width: 20px; height: 20px; }

        .google-block[hidden] { display: none; }
        .google-role-note { margin: -8px 0 0; text-align: center; }
        .google-role-note[hidden] { display: none; }
        .google-block { display: grid; gap: 16px; }

        .login-help { margin: 2px 0 0; color: var(--muted); font-size: 12.5px; text-align: center; }

        /* Same as the dashboard footer badge */
        /* "Powered by Sequoia": bottom centre of the blue side, on a white badge so the logo reads */
        .login-powered {
            display: flex;
            gap: 8px;
            align-items: center;
            margin: 0;
            color: #7a7896;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .login-powered img { display: block; width: auto; height: 26px; }

        .login-powered--brand {
            position: absolute;
            z-index: 1;
            bottom: 20px;
            left: 50%;
            padding: 6px 14px 6px 16px;
            white-space: nowrap;
            background: #fff;
            border-radius: 999px;
            box-shadow: 0 6px 18px rgb(10 9 40 / 35%);
            transform: translateX(-50%);
        }

        /* Below the form: phones and tablets only */
        .login-powered--form { display: none; }

        /* Short screens: keep the track clear of the text. */
        @media (max-height: 760px) and (min-width: 981px) {
            .brand-track { width: 440px; right: -190px; bottom: -170px; }
        }

        /*
         * Desktop heights: the form is made more compact step by step so everything fits on one screen
         * without scrolling. Field text stays 16px throughout.
         */
        @media (min-width: 981px) {
            .login-form-panel { padding-top: 20px; padding-bottom: 20px; }
            .login-form-inner { padding: 26px 32px 22px; }
            .login-subtitle { margin-bottom: 18px; }
            legend, .field-label { margin-bottom: 5px; }
            form, .field-group { gap: 14px; }
            .google-block { gap: 12px; }
        }

        /* Up to 900px tall (most laptops) */
        @media (min-width: 981px) and (max-height: 900px) {
            .login-form-panel { padding-top: 14px; padding-bottom: 14px; }
            .login-form-inner { padding: 22px 30px 18px; }
            .login-form-panel h3#loginTitle { font-size: 24px; }
            .login-subtitle { margin: 2px 0 14px; font-size: 13.5px; }
            form, .field-group { gap: 12px; }
            .google-block { gap: 10px; }
            .field-input input, .field-input select, .btn-signin, .btn-google { min-height: 44px; }
            .login-options { margin: -4px 0; }
            .login-powered--brand { bottom: 14px; }
            .login-powered img { height: 22px; }
            .brand-side { padding-top: 28px; padding-bottom: 64px; }
            .brand-highlights { gap: 8px; margin-top: 20px; }
            .brand-highlights li { padding: 9px 18px; font-size: 14px; }
        }

        /* Up to 760px tall (1366 × 768 laptops and similar) */
        @media (min-width: 981px) and (max-height: 760px) {
            .brand-side { gap: 24px; }
            .brand-copy h1 { font-size: clamp(24px, 2.2vw, 32px); }
            .brand-lead { margin-top: 10px; font-size: 15px; }
            .brand-highlights { margin-top: 16px; }
            .brand-highlights li { padding: 7px 16px; font-size: 13.5px; }
            .login-form-inner { padding: 18px 28px 16px; }
            .login-form-panel h3#loginTitle { margin-bottom: 12px; font-size: 22px; }
            .login-subtitle, .login-help { display: none; }
            legend, .field-label { margin-bottom: 4px; font-size: 12.5px; }
            form, .field-group { gap: 10px; }
            .google-block { gap: 8px; }
            .field-input input, .field-input select, .btn-signin, .btn-google { min-height: 42px; }
            .password-toggle { width: 34px; height: 34px; }
            .login-divider { font-size: 10px; }
            .login-alert, .login-notice { margin-bottom: 10px; padding-top: 8px; padding-bottom: 8px; }
        }

        /* Up to 660px tall: the reCAPTCHA box is scaled down a little too */
        @media (min-width: 981px) and (max-height: 660px) {
            .login-form-panel { padding-top: 8px; padding-bottom: 8px; }
            .brand-lead { display: none; }
            .brand-highlights { margin-top: 14px; }
        }

        /* Tablets and phones: slim blue header above the form. */
        @media (max-width: 980px) {
            /* Safety net: nothing may make the page wider than the phone */
            html, body { max-width: 100%; overflow-x: hidden; }
            /* 16px on phones and tablets so iPhones don't zoom in when a field is tapped */
            .field-input input, .field-input select { font-size: 16px; }
            .login-shell { grid-template-columns: minmax(0, 1fr); grid-template-rows: auto 1fr; }

            .brand-side {
                align-items: center;
                gap: 12px;
                padding: 26px 20px 58px;
                text-align: center;
            }

            .brand-logo { align-self: center; }
            .brand-logo img { width: 140px; }
            .brand-eyebrow { justify-content: center; margin-bottom: 8px; font-size: 11px; }
            .brand-copy h1 { font-size: 22px; }
            .brand-lead, .brand-highlights, .brand-tagline { display: none; }
            .brand-track { right: -230px; bottom: -230px; width: 440px; opacity: .55; }

            .login-form-panel {
                position: relative;
                justify-content: flex-start;
                margin-top: -30px;
                padding: 28px 20px calc(22px + env(safe-area-inset-bottom));
                border-radius: 22px 22px 0 0;
                box-shadow: 0 -10px 24px rgb(10 9 40 / 22%);
            }

            .login-form-inner { padding: 0; background: transparent; border: 0; box-shadow: none; }
            .login-powered--brand { display: none; }
            .login-powered--form { display: flex; justify-content: center; margin-top: 24px; }

            .login-form-panel h3#loginTitle { font-size: 22px; text-align: center; }
            /* Phones and tablets: only what's needed to sign in (help contact is in the top bar) */
            .login-subtitle, .login-help { display: none; }
            /* Phones and tablets: the welcome heading shows too, with a little space under it */
            .login-form-panel h3#loginTitle { margin-bottom: 16px; }
        }

        /* Small phones */
        /* Tablets: no room for the hours */
        @media (max-width: 1100px) {
            .top-bar-hours { display: none; }
        }

        /*
         * Phones: the top bar wraps into two centred lines (email and phone, then the social icons)
         * so it is never wider than the screen. A wider bar made the whole page wider than the phone,
         * which also made the "I am a" pop-up list spill past the screen.
         */
        @media (max-width: 560px) {
            .top-bar { flex-wrap: wrap; gap: 6px 10px; justify-content: center; padding-top: 7px; padding-bottom: 8px; }
            .top-bar-help { flex-wrap: wrap; gap: 4px 10px; justify-content: center; max-width: 100%; }
            .top-bar-label, .top-bar-preview { display: none; }
            .top-bar-phone { padding-left: 10px; }
            .top-bar-mail { max-width: 100%; }
        }

        @media (max-width: 420px) {
            .brand-side { padding: 20px 14px 54px; }
            .brand-eyebrow { display: none; }
            .brand-copy h1 { font-size: 19px; }
            .login-form-panel { padding-right: 16px; padding-left: 16px; }
        }


        /* "Welcome to GoForFit" heading (h3) at the top of the white card, centred above the subtitle:
           "Welcome to" in GoForFit navy and "GoForFit" in a deeper logo orange (#e06e00, readable on white) */
        .login-form-panel h3#loginTitle { color: var(--logo-navy); text-align: center; font-size: 21px; }
        .login-title-brand { color: #e06e00; }
        @media (min-width: 981px) and (max-height: 900px) {
            .login-form-panel h3#loginTitle { font-size: 20px; }
        }
        @media (min-width: 981px) and (max-height: 760px) {
            .login-form-panel h3#loginTitle { font-size: 19px; }
        }
        @media (max-width: 980px) {
            .login-form-panel h3#loginTitle { font-size: 20px; }
        }
        .login-subtitle { text-align: center; }

        /* ---------- Background of the form section: basketball shots ----------
           A hoop stands near the right edge. Every 4.5s a basketball is thrown from the bottom left in a high
           arc (it passes behind the card), drops through the rim, the net ripples, and the ball bounces once on
           the floor and fades. The ball moves sideways on .shot and up/down on .shot-ball, which together make
           the curve. The hoop is drawn twice (back and front) so the ball goes through the net, not in front of it.
           For people whose device asks for reduced motion only the hoop shows. */
        .login-form-panel { isolation: isolate; }
        .login-form-inner { position: relative; z-index: 5; }
        .form-bg-court {
            --ball: 46px;
            --hoop-top: 22%;
            /* Hoop width; the rim's centre and height, and the ball's landing point, scale with it */
            --hoop-w: 90px;
            /* PLAYER: height of the boy who throws the ball; his position and the ball's start scale with it */
            --player-h: 130px;
            position: absolute;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            border-radius: inherit;
            pointer-events: none;
        }
        /* Floor line */
        .form-bg-court::after {
            position: absolute;
            right: 0;
            bottom: 6%;
            left: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgb(41 39 117 / 14%) 15%, rgb(41 39 117 / 14%) 85%, transparent);
            content: "";
        }
        .hoop {
            position: absolute;
            top: var(--hoop-top);
            right: 2%;
            width: var(--hoop-w);
            height: calc(var(--hoop-w) * 110 / 90);
            overflow: visible;
        }
        .hoop--back { z-index: 1; opacity: .9; }
        .hoop--front { z-index: 3; }
        /* Net ripple as the ball goes through */
        .hoop-net {
            transform-box: fill-box;
            transform-origin: 50% 0;
            animation: netSwish 4.5s ease-in-out infinite;
        }
        @keyframes netSwish {
            0%, 58% { transform: scale(1, 1); }
            66% { transform: scale(.92, 1.2); }
            74% { transform: scale(1.03, .95); }
            82%, 100% { transform: scale(1, 1); }
        }
        /* Sideways: from the left to above the rim, then straight down */
        .shot {
            position: absolute;
            top: 0;
            bottom: 0;
            z-index: 2;
            width: var(--ball);
            animation: shotAcross 4.5s linear infinite;
        }
        @keyframes shotAcross {
            /* PLAYER: the ball stays in the boy's hands until he releases it at 10% */
            0%, 10% { left: 5%; }
            60%, 100% { left: calc(98% - var(--hoop-w) / 2 - var(--ball) / 2); }
        }
        /* Up and down: rise slowing, fall speeding up, through the net, one bounce, fade */
        .shot-ball {
            position: absolute;
            left: 0;
            width: var(--ball);
            height: var(--ball);
            animation: shotUpDown 4.5s infinite;
        }
        @keyframes shotUpDown {
            /* PLAYER: the ball starts above the boy's head, dips as he crouches and rises as he jumps and releases */
            0% { top: calc(94% - var(--player-h) * .92 - var(--ball)); opacity: 0; }
            3% { opacity: 1; }
            5% { top: calc(94% - var(--player-h) * .92 - var(--ball) + 6px); }
            10% { top: calc(94% - var(--player-h) * .92 - var(--ball) - 12px); animation-timing-function: ease-out; }
            36% { top: 3%; animation-timing-function: ease-in; }
            60% { top: calc(var(--hoop-top) + var(--hoop-w) * .44 - var(--ball) / 2); animation-timing-function: linear; }
            70% { top: calc(var(--hoop-top) + var(--hoop-w) * 1.22 - var(--ball) / 2); animation-timing-function: ease-in; }
            86% { top: calc(94% - var(--ball)); animation-timing-function: ease-out; }
            92% { top: calc(94% - var(--ball) - 50px); animation-timing-function: ease-in; }
            97% { top: calc(94% - var(--ball)); opacity: 1; }
            100% { top: calc(94% - var(--ball)); opacity: 0; }
        }
        .shot-ball svg {
            display: block;
            width: 100%;
            height: 100%;
            animation: ballSpin 1.1s linear infinite;
        }
        @keyframes ballSpin {
            to { transform: rotate(360deg); }
        }
        /* PLAYER: a boy standing on the floor at the bottom left who throws each shot. He crouches, jumps as he
           releases the ball, follows through with his arms, then raises them again for the next ball. */
        .player {
            position: absolute;
            bottom: 6%;
            left: calc(5% + var(--ball) / 2 - var(--player-h) * 41 / 130);
            z-index: 1;
            width: calc(var(--player-h) * 70 / 130);
            height: var(--player-h);
            overflow: visible;
            transform-origin: 50% 100%;
            animation: playerJump 4.5s ease-in-out infinite;
        }
        @keyframes playerJump {
            0%, 1% { transform: translateY(0) scaleY(1); }
            5% { transform: translateY(0) scaleY(.94); }
            10% { transform: translateY(-12px) scaleY(1.02); }
            17%, 100% { transform: translateY(0) scaleY(1); }
        }
        .player-arms {
            transform-box: view-box;
            transform-origin: 34px 40px;
            animation: playerArms 4.5s ease-in-out infinite;
        }
        @keyframes playerArms {
            0%, 8% { transform: rotate(0deg); }
            16%, 78% { transform: rotate(48deg); }
            95%, 100% { transform: rotate(0deg); }
        }
        /* SHADOWS: soft navy ovals on the floor line.
           - Under the boy: it shrinks and fades while he is in the air, and widens a little when he crouches.
           - Where the ball lands (below the hoop): it appears as the ball falls out of the net, grows and darkens
             as the ball nears the floor, shrinks during the bounce, and fades with the ball. */
        .player-shadow,
        .ball-shadow {
            position: absolute;
            bottom: calc(6% - 4px);
            z-index: 0;
            height: 8px;
            border-radius: 50%;
            background: radial-gradient(closest-side, rgb(41 39 117 / 32%), transparent);
        }
        .player-shadow {
            left: calc(5% + var(--ball) / 2 - var(--player-h) * 32 / 130);
            width: calc(var(--player-h) * 52 / 130);
            animation: playerShadow 4.5s ease-in-out infinite;
        }
        @keyframes playerShadow {
            0%, 1% { transform: scale(1); opacity: 1; }
            5% { transform: scale(1.08, 1); opacity: 1; }
            10% { transform: scale(.7); opacity: .5; }
            17%, 100% { transform: scale(1); opacity: 1; }
        }
        .ball-shadow {
            left: calc(98% - var(--hoop-w) / 2 - var(--ball) * .6);
            width: calc(var(--ball) * 1.2);
            opacity: 0;
            animation: ballShadow 4.5s infinite;
        }
        @keyframes ballShadow {
            0%, 62% { transform: scale(.3); opacity: 0; }
            70% { transform: scale(.5); opacity: .3; animation-timing-function: ease-in; }
            86% { transform: scale(1); opacity: 1; animation-timing-function: ease-out; }
            92% { transform: scale(.75); opacity: .55; animation-timing-function: ease-in; }
            97% { transform: scale(1); opacity: 1; }
            100% { transform: scale(1); opacity: 0; }
        }
        /* Phones and tablets: a smaller hoop, ball and player, a little faded */
        @media (max-width: 980px) {
            .form-bg-court { --ball: 34px; --hoop-top: 12%; --hoop-w: 68px; --player-h: 100px; opacity: .75; }
        }

        /*
         * MOBILE ONE-SCREEN: on phones and tablets the whole page fits on one screen, with no scrolling.
         * - Top bar: one line (email, phone as an icon, social icons).
         * - Navy header: only the GoForFit logo (the headline and "FOR SCHOOLS" are hidden on phones).
         * - Form: field labels are hidden on screen (each field still has its icon and placeholder, and screen
         *   readers still read the labels), with tighter spacing and slightly shorter fields and buttons.
         * - Very short screens: the "OR" line and "Powered by" are hidden too.
         * If a screen is still too short (e.g. while an error message shows), only the form area scrolls.
         */
        @media (max-width: 980px) {
            html, body { height: 100%; overflow: hidden; }
            body { display: flex; flex-direction: column; height: 100vh; height: 100dvh; }
            .top-bar { flex: 0 0 auto; }
            .login-shell { flex: 1 1 auto; min-height: 0; grid-template-rows: auto minmax(0, 1fr); }

            /* Top bar: a single line */
            .top-bar { flex-wrap: nowrap; gap: 8px; justify-content: space-between; min-height: 36px; padding: 4px 12px; }
            .top-bar-help { flex-wrap: nowrap; gap: 8px; min-width: 0; }
            .top-bar-label, .top-bar-preview, .top-bar-hours { display: none; }
            .top-bar-mail { font-size: 12px; }
            .top-bar-phone { padding-left: 8px; }
            .top-bar-phone span { display: none; }
            .top-bar-social { gap: 5px; }
            .top-bar-social a, .top-bar-social .is-pending { width: 24px; height: 24px; }
            .top-bar-social svg { width: 12px; height: 12px; }

            /* Navy header: the logo, then the short text that changes with the user type
               ("FOR SCHOOLS" / "FOR TRAINERS" / "FOR PARENTS" and the headline), compact and centred.
               The longer description and highlights stay hidden on phones. */
            /* MOBILE LOGO SPACE: about 40px above the logo (was 12px) */
            .brand-side { gap: 6px; padding: 40px 16px 32px; }
            .brand-logo img { width: 116px; }
            .brand-copy { display: block; max-width: 420px; }
            .brand-eyebrow { display: flex; justify-content: center; margin-bottom: 2px; font-size: 10.5px; }
            .brand-copy h1 { margin: 0; font-size: 17px; line-height: 1.3; }

            /* Form */
            .login-form-panel {
                display: flex;
                flex-direction: column;
                min-height: 0;
                /* MOBILE: no overlap with the navy header (was -20px) */
                margin-top: 0;
                /* MOBILE: square corners on the form area (was rounded 22px at the top) */
                border-radius: 0;
                padding: 20px 16px calc(10px + env(safe-area-inset-bottom));
                overflow-y: auto;
            }
            .login-form-panel h3#loginTitle { margin-bottom: 10px; font-size: 19px; }
            form, .field-group { gap: 10px; }
            .field-label {
                position: absolute;
                width: 1px;
                height: 1px;
                margin: -1px;
                padding: 0;
                overflow: hidden;
                clip: rect(0 0 0 0);
                white-space: nowrap;
                border: 0;
            }
            .field-input input, .field-input select { min-height: 44px; }
            .login-options { margin: -2px 0; }
            .remember, .login-link { min-height: 28px; }
            .btn-signin, .btn-google { min-height: 44px; }
            .recaptcha-terms { margin: -2px 0 0; font-size: 10.5px; line-height: 1.35; }
            .google-block { gap: 8px; }
            .login-divider { font-size: 10px; }
            .login-powered--form { padding-top: 10px; }
            .login-powered img { height: 22px; }

            /* MOBILE CENTRE: the form sits in the middle of the space below the navy header (equal space above
               and below it), and is never wider than 420px on tablets; "Powered by" stays at the bottom */
            .login-form-panel { justify-content: flex-start; }
            /* MOBILE GAP: the form now starts straight under the navy header (was centred, which left a big gap
               above the first field); the spare space is below it, where the football scene plays */
            .login-form-inner { width: 100%; max-width: 420px; margin: 0 auto auto; }

            /* MOBILE LOGO ONLY: the navy header already shows the GoForFit logo, so the "Welcome to GoForFit"
               heading is hidden on phones (screen readers still read it as the name of the form) */
            .login-form-panel h3#loginTitle {
                position: absolute;
                width: 1px;
                height: 1px;
                margin: -1px;
                padding: 0;
                overflow: hidden;
                clip: rect(0 0 0 0);
                white-space: nowrap;
                border: 0;
            }

            /* A smaller basketball scene, so it stays in the background */
            /* MOBILE HOOP HIGHER: the hoop sits near the top of the form area (was 12% down), so the shot is
               seen above the fields; the ball's arc and landing follow the hoop */
            .form-bg-court { --ball: 26px; --hoop-w: 54px; --player-h: 72px; --hoop-top: 1%; }
        }

        /* Very short screens (e.g. small phones with the browser bars showing) */
        @media (max-width: 980px) and (max-height: 620px) {
            .brand-side { gap: 4px; padding-top: 8px; padding-bottom: 28px; }
            .brand-logo img { width: 100px; }
            /* Short screens: just the headline under the logo */
            .brand-eyebrow { display: none; }
            .brand-copy h1 { font-size: 15px; }
            .login-form-panel h3#loginTitle { margin-bottom: 6px; font-size: 17px; }
            form, .field-group { gap: 8px; }
            .field-input input, .field-input select { min-height: 42px; }
            .btn-signin, .btn-google { min-height: 42px; }
            .login-divider { display: none; }
            .login-powered--form { display: none; }
        }

        /* Narrow phones: the email shows as an icon too, so the top bar stays on one line */
        @media (max-width: 360px) {
            .top-bar-mail > span { display: none; }
            .top-bar-phone { padding-left: 8px; }
        }

        /* ---------- MOBILE FOOTBALL: phones and tablets show a football goal instead of the basketball ----------
           A goal stands on the floor at the bottom right. Every 4s the boy swings his leg back and kicks; the
           football rolls and rises along the floor into the net (it ripples), rests there, fades, and the next
           kick starts. Desktop keeps the basketball shots. */
        .form-bg-football { display: none; }
        @media (max-width: 980px) {
            .form-bg-court { display: none; }
            .form-bg-football {
                --fb-ball: 20px;
                --fb-player-h: 66px;
                --fb-goal-w: 84px;
                position: absolute;
                inset: 0;
                z-index: 0;
                display: block;
                overflow: hidden;
                pointer-events: none;
            }
            /* Floor line */
            .form-bg-football::after {
                position: absolute;
                right: 0;
                bottom: 6%;
                left: 0;
                height: 1px;
                background: linear-gradient(90deg, transparent, rgb(41 39 117 / 14%) 15%, rgb(41 39 117 / 14%) 85%, transparent);
                content: "";
            }
            .fb-player {
                position: absolute;
                bottom: 6%;
                left: 4%;
                z-index: 1;
                width: calc(var(--fb-player-h) * 70 / 130);
                height: var(--fb-player-h);
                overflow: visible;
            }
            .fb-player-shadow,
            .fb-ball-shadow {
                position: absolute;
                bottom: calc(6% - 4px);
                z-index: 0;
                height: 7px;
                border-radius: 50%;
                background: radial-gradient(closest-side, rgb(41 39 117 / 30%), transparent);
            }
            .fb-player-shadow { left: 4%; width: calc(var(--fb-player-h) * 50 / 130); }
            /* Kicking leg: swings back, then through as the ball is struck at 12% */
            .fb-kick-leg {
                transform-box: view-box;
                transform-origin: 36px 86px;
                animation: fbKick 4s ease-in-out infinite;
            }
            @keyframes fbKick {
                0%, 2% { transform: rotate(0deg); }
                9% { transform: rotate(32deg); }
                13% { transform: rotate(-48deg); }
                22%, 100% { transform: rotate(0deg); }
            }
            /* The ball: rolls from the boy's foot to the goal, rising a little into the net */
            .fb-ball {
                position: absolute;
                bottom: 6%;
                left: calc(4% + var(--fb-player-h) * 42 / 130);
                z-index: 2;
                width: var(--fb-ball);
                height: var(--fb-ball);
                animation: fbBall 4s infinite;
            }
            .fb-ball svg { display: block; width: 100%; height: 100%; animation: ballSpin .7s linear infinite; }
            @keyframes fbBall {
                0% { opacity: 0; }
                4%, 12% { left: calc(4% + var(--fb-player-h) * 42 / 130); bottom: 6%; opacity: 1; animation-timing-function: ease-out; }
                52% { left: calc(97% - var(--fb-goal-w) * .45); bottom: calc(6% + var(--fb-goal-w) * .22); opacity: 1; animation-timing-function: ease-in; }
                60%, 82% { left: calc(97% - var(--fb-goal-w) * .4); bottom: 6%; opacity: 1; }
                92%, 100% { left: calc(97% - var(--fb-goal-w) * .4); bottom: 6%; opacity: 0; }
            }
            .fb-ball-shadow { width: calc(var(--fb-ball) * 1.1); animation: fbBallShadow 4s infinite; }
            @keyframes fbBallShadow {
                0% { opacity: 0; }
                4%, 12% { left: calc(4% + var(--fb-player-h) * 42 / 130); transform: scale(1); opacity: 1; animation-timing-function: ease-out; }
                52% { left: calc(97% - var(--fb-goal-w) * .45); transform: scale(.6); opacity: .5; animation-timing-function: ease-in; }
                60%, 82% { left: calc(97% - var(--fb-goal-w) * .4); transform: scale(1); opacity: 1; }
                92%, 100% { left: calc(97% - var(--fb-goal-w) * .4); opacity: 0; }
            }
            /* The goal, drawn in front of the ball so the ball sits inside the net */
            .fb-goal {
                position: absolute;
                right: 3%;
                bottom: 6%;
                z-index: 3;
                width: var(--fb-goal-w);
                height: calc(var(--fb-goal-w) * 60 / 90);
                overflow: visible;
            }
            .fb-goal-net {
                transform-box: fill-box;
                transform-origin: 100% 50%;
                animation: fbNet 4s ease-in-out infinite;
            }
            @keyframes fbNet {
                0%, 50% { transform: scale(1, 1); }
                56% { transform: scale(1.12, 1.04); }
                64% { transform: scale(.97, 1); }
                70%, 100% { transform: scale(1, 1); }
            }
        }
        /* MOBILE NO ANIMATION: phones and tablets show no background animation (neither the football goal nor
           the basketball); the football code above stays in case it is wanted again */
        @media (max-width: 980px) {
            .form-bg-football, .form-bg-court { display: none !important; }
        }
        @media (max-width: 980px) and (prefers-reduced-motion: reduce) {
            .fb-kick-leg, .fb-goal-net { animation: none; }
            .fb-ball, .fb-ball-shadow { display: none; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; }
            .brand-copy.is-changing { animation: none; }
            /* Basketball: the hoop stays, no shots */
            .shot, .hoop-net, .player, .player-arms, .player-shadow { animation: none; }
            .ball-shadow { display: none; }
            .shot { display: none; }
        }
    </style>
</head>
<body>
    {{-- Top bar: help contact (and, while in preview, a Preview tag); social icons only for accounts set in config/login_preview.php --}}
    @php
        $socialIcons = [
            'facebook' => ['Facebook', '<path fill="currentColor" d="M14 8h3V4h-3a4 4 0 0 0-4 4v2H7v4h3v8h4v-8h3l1-4h-4V8z"/>'],
            'instagram' => ['Instagram', '<rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1.3" fill="currentColor"/>'],
            'youtube' => ['YouTube', '<path fill="currentColor" d="M22 8.2a3 3 0 0 0-2.1-2.1C18 5.6 12 5.6 12 5.6s-6 0-7.9.5A3 3 0 0 0 2 8.2 31 31 0 0 0 1.6 12 31 31 0 0 0 2 15.8a3 3 0 0 0 2.1 2.1c1.9.5 7.9.5 7.9.5s6 0 7.9-.5a3 3 0 0 0 2.1-2.1 31 31 0 0 0 .4-3.8 31 31 0 0 0-.4-3.8zM10 15V9l5.2 3L10 15z"/>'],
            'linkedin' => ['LinkedIn', '<path fill="currentColor" d="M4.5 3.5a2 2 0 1 1 0 4 2 2 0 0 1 0-4zM3 9h3v12H3V9zm6 0h3v1.7c.5-.9 1.7-1.9 3.5-1.9 3.6 0 4.5 2.3 4.5 5.4V21h-3v-6.1c0-1.5-.1-3.3-2.1-3.3s-2.4 1.6-2.4 3.2V21H9V9z"/>'],
            'x' => ['X', '<path fill="currentColor" d="M17.8 3h3.1l-6.8 7.8L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.3-8.3L2 3h6.4l4.4 5.8L17.8 3zm-1.1 16.2h1.7L7.4 4.7H5.6l11.1 14.5z"/>'],
        ];
    @endphp
    <header class="top-bar">
        <div class="top-bar-help">
            
            @if ($supportEmail)
            <a class="top-bar-mail" href="mailto:{{ $supportEmail }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><path d="m22 6-10 7L2 6"/></svg>
                <span><span class="top-bar-label">Need help logging in? </span>{{ $supportEmail }}</span>
            </a>
            @endif
            @if ($supportPhone)
            <a class="top-bar-mail top-bar-phone" href="tel:{{ preg_replace('/[^0-9+]/', '', $supportPhone) }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>
                <span><span class="top-bar-label">Call us </span>{{ $supportPhone }}</span>
            </a>
            @if ($supportHours)
            <span class="top-bar-hours">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                {{ $supportHours }}
            </span>
            @endif
            @endif
        </div>
        @if ($socialLinks !== [])
        <ul class="top-bar-social" aria-label="GoForFit on social media">
            @foreach ($socialLinks as $network => $url)
                @isset($socialIcons[$network])
                <li>
                    @if ($url !== '')
                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="GoForFit on {{ $socialIcons[$network][0] }}"><svg viewBox="0 0 24 24" aria-hidden="true">{!! $socialIcons[$network][1] !!}</svg></a>
                    @else
                    {{-- No link yet: the icon shows, but isn't clickable --}}
                    <span class="is-pending" role="img" aria-label="GoForFit on {{ $socialIcons[$network][0] }}: coming soon" title="{{ $socialIcons[$network][0] }}: coming soon"><svg viewBox="0 0 24 24" aria-hidden="true">{!! $socialIcons[$network][1] !!}</svg></span>
                    @endif
                </li>
                @endisset
            @endforeach
        </ul>
        @endif
    </header>

    <main class="login-shell">
        <section class="brand-side" aria-label="About GoForFit">
            <a class="brand-logo" href="{{ url('/') }}"><img src="{{ asset('resources/images/goforfit-logo-white-600.png') }}" alt="GoForFit home"></a>

            <div class="brand-copy" data-brand-copy>
                <p class="brand-eyebrow" data-brand="eyebrow">{{ $brand['eyebrow'] }}</p>
                <h1 data-brand="title">{{ $brand['title'] }}</h1>
                <p class="brand-lead" data-brand="lead">{{ $brand['lead'] }}</p>

                {{-- Highlights, as on the live login page; their text follows the chosen user type --}}
                <ul class="brand-highlights">
                    <li>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/></svg>
                        <span><strong data-brand-point="0">{{ $brand['points'][0][0] }}</strong><span data-brand-detail="0">@if ($brand['points'][0][1] !== '') · {{ $brand['points'][0][1] }}@endif</span></span>
                    </li>
                    <li>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
                        <span><strong data-brand-point="1">{{ $brand['points'][1][0] }}</strong><span data-brand-detail="1">@if ($brand['points'][1][1] !== '') · {{ $brand['points'][1][1] }}@endif</span></span>
                    </li>
                    <li>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/></svg>
                        <span><strong data-brand-point="2">{{ $brand['points'][2][0] }}</strong><span data-brand-detail="2">@if ($brand['points'][2][1] !== '') · {{ $brand['points'][2][1] }}@endif</span></span>
                    </li>
                </ul>
            </div>

            <p class="brand-tagline">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M10 7H6a3 3 0 0 0-3 3v4h4v4l3-4V7zm11 0h-4a3 3 0 0 0-3 3v4h4v4l3-4V7z"/></svg>
                <span>Active Schools. Active Communities.</span>
            </p>

            <div class="login-powered login-powered--brand" role="img" aria-label="Powered by Sequoia Fitness and Sports Technology">
                <span aria-hidden="true">Powered by</span>
                <img src="{{ asset('resources/images/sequoia-logo-transparent.png') }}" alt="">
            </div>

            {{-- Decoration only: a running track, four lanes in the Sequoia logo colours --}}
            <svg class="brand-track" viewBox="0 0 620 420" fill="none" aria-hidden="true" focusable="false">
                <rect x="10" y="10" width="600" height="400" rx="200" stroke="rgb(255 255 255 / 10%)" stroke-width="56"/>
                <rect x="10" y="10" width="600" height="400" rx="200" stroke="#ffffff" stroke-opacity=".55" stroke-width="3"/>
                <rect x="40" y="40" width="540" height="340" rx="170" stroke="#ffcc00" stroke-width="3"/>
                <rect x="70" y="70" width="480" height="280" rx="140" stroke="#009d40" stroke-width="3"/>
                <rect x="100" y="100" width="420" height="220" rx="110" stroke="#e60a00" stroke-width="3"/>
                <rect x="130" y="130" width="360" height="160" rx="80" stroke="#ffffff" stroke-opacity=".35" stroke-width="2" stroke-dasharray="6 10"/>
            </svg>
        </section>

        <section class="login-form-panel" aria-labelledby="loginTitle">
            {{-- Background: basketball shots. A ball is thrown from the bottom left in a high arc, drops through the hoop
                 on the right (the net ripples), bounces once and fades; one shot every few seconds. --}}
            <div class="form-bg-court" aria-hidden="true">
                {{-- Back of the hoop (behind the ball): backboard and the back of the rim --}}
                <svg class="hoop hoop--back" viewBox="0 0 90 110" focusable="false">
                    <rect x="8" y="2" width="74" height="48" rx="4" fill="#fff" stroke="#292775" stroke-width="2"/>
                    <rect x="31" y="20" width="28" height="22" rx="2" fill="none" stroke="#ff8000" stroke-width="2"/>
                    <path d="M45 50v4" stroke="#292775" stroke-width="3"/>
                    <path d="M18 56a27 5 0 0 1 54 0" fill="none" stroke="#e05a00" stroke-width="3"/>
                </svg>
                {{-- PLAYER: the boy who throws the ball (orange GoForFit jersey, navy shorts); his arms are a separate group so they can swing --}}
                {{-- SHADOWS: under the boy, and on the floor where the ball lands below the hoop --}}
                <span class="player-shadow"></span>
                <span class="ball-shadow"></span>
                <svg class="player" viewBox="0 0 70 130" focusable="false">
                    <g stroke-linecap="round">
                        <path d="M31 86l-4 24-2 13M39 86l3 24 2 13" stroke="#c98a5c" stroke-width="6" fill="none"/>
                        <ellipse cx="24" cy="125" rx="7" ry="3.5" fill="#fff" stroke="#292775" stroke-width="1.5"/>
                        <ellipse cx="46" cy="125" rx="7" ry="3.5" fill="#fff" stroke="#292775" stroke-width="1.5"/>
                        <path d="M24 68h22l3 22H38l-3-10-3 10H21z" fill="#292775"/>
                        <path d="M25 36h18l3 34H22z" fill="#ff8000"/>
                        <path d="M26 37q8 6 16 0" stroke="#292775" stroke-width="2" fill="none"/>
                        <rect x="31" y="29" width="6" height="8" fill="#c98a5c"/>
                        <circle cx="34" cy="22" r="10" fill="#d9a273"/>
                        <path d="M24 21a10 10 0 0 1 20-3c-5-3-11-3-15 0-2 1-3 2-5 3z" fill="#2b1d14"/>
                    </g>
                    <g class="player-arms" stroke="#d9a273" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" fill="none">
                        <path d="M28 40l3-16 6-14"/>
                        <path d="M40 40l2-15 3-14"/>
                    </g>
                </svg>
                <div class="shot">
                    <span class="shot-ball"><svg viewBox="0 0 40 40" focusable="false"><circle cx="20" cy="20" r="18" fill="#f2891f" stroke="#8a3f00" stroke-width="1.5"/><path d="M20 2v36M2 20h36M7.3 7.3c4.8 3.6 7.2 7.8 7.2 12.7s-2.4 9.1-7.2 12.7M32.7 7.3c-4.8 3.6-7.2 7.8-7.2 12.7s2.4 9.1 7.2 12.7" stroke="#8a3f00" stroke-width="1.4" fill="none"/></svg></span>
                </div>
                {{-- Front of the hoop (in front of the ball): net and the front of the rim --}}
                <svg class="hoop hoop--front" viewBox="0 0 90 110" focusable="false">
                    <g class="hoop-net" stroke="#9aa0c8" stroke-width="1.4" fill="none">
                        <path d="M18 56l8 40M30 58l4 38M45 59v37M60 58l-4 38M72 56l-8 40"/>
                        <path d="M19 66h52M22 77h46M25 88h40M26 96h38"/>
                    </g>
                    <path d="M18 56a27 5 0 0 0 54 0" fill="none" stroke="#ff8000" stroke-width="3.5"/>
                </svg>
            </div>
            {{-- MOBILE FOOTBALL: phones and tablets only. The boy kicks a football along the floor into the goal on the right. --}}
            <div class="form-bg-football" aria-hidden="true">
                <span class="fb-player-shadow"></span>
                <span class="fb-ball-shadow"></span>
                <svg class="fb-player" viewBox="0 0 70 130" focusable="false">
                    <g stroke-linecap="round">
                        {{-- Standing leg and its shoe --}}
                        <path d="M32 86l-3 24-1 13" stroke="#c98a5c" stroke-width="6" fill="none"/>
                        <ellipse cx="27" cy="125" rx="7" ry="3.5" fill="#fff" stroke="#292775" stroke-width="1.5"/>
                        <path d="M24 68h22l3 22H38l-3-10-3 10H21z" fill="#292775"/>
                        <path d="M25 36h18l3 34H22z" fill="#ff8000"/>
                        <path d="M26 37q8 6 16 0" stroke="#292775" stroke-width="2" fill="none"/>
                        {{-- Arms down, slightly out for balance --}}
                        <path d="M26 40l-7 14-2 12M42 40l7 14 3 11" stroke="#d9a273" stroke-width="5" stroke-linejoin="round" fill="none"/>
                        <rect x="31" y="29" width="6" height="8" fill="#c98a5c"/>
                        <circle cx="34" cy="22" r="10" fill="#d9a273"/>
                        <path d="M24 21a10 10 0 0 1 20-3c-5-3-11-3-15 0-2 1-3 2-5 3z" fill="#2b1d14"/>
                    </g>
                    {{-- Kicking leg (swings at the hip) --}}
                    <g class="fb-kick-leg" stroke-linecap="round">
                        <path d="M37 86l2 24 1 13" stroke="#c98a5c" stroke-width="6" fill="none"/>
                        <ellipse cx="44" cy="125" rx="7" ry="3.5" fill="#fff" stroke="#292775" stroke-width="1.5"/>
                    </g>
                </svg>
                <span class="fb-ball"><svg viewBox="0 0 40 40" focusable="false"><circle cx="20" cy="20" r="18" fill="#fff" stroke="#292775" stroke-width="1.6"/><path d="M20 12l7 5-3 8h-8l-3-8z" fill="#292775"/><path d="M20 12V3M27 17l8-3M24 25l5 8M16 25l-5 8M13 17l-8-3" stroke="#292775" stroke-width="1.4"/></svg></span>
                {{-- Goal: net (ripples when the ball goes in), then the white posts and crossbar in front --}}
                <svg class="fb-goal" viewBox="0 0 90 60" focusable="false">
                    <g class="fb-goal-net" stroke="#9aa0c8" stroke-width="1" fill="rgb(255 255 255 / 35%)">
                        <path d="M8 6h76v54H8z"/>
                        <path d="M20 6v54M32 6v54M44 6v54M56 6v54M68 6v54M8 18h76M8 30h76M8 42h76M8 54h76" fill="none"/>
                    </g>
                    <path d="M6 60V4h80v56" fill="none" stroke="#fff" stroke-width="5" stroke-linejoin="round"/>
                    <path d="M6 60V4h80v56" fill="none" stroke="#292775" stroke-width="1.4" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="login-form-inner">
            <h3 id="loginTitle">Welcome to <span class="login-title-brand">GoForFit</span></h3>
            <p class="login-subtitle">Choose your role and enter your details to open your dashboard.</p>

            @if ($signInError)
            <div class="login-alert" role="alert">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
                <span>{{ $signInError }}</span>
            </div>
            @endif

            @unless ($recaptchaSiteKey)
            <p class="login-notice" role="note">The security check (reCAPTCHA) is not configured on this server, so this page logs in without it.</p>
            @endunless

            <form id="loginForm" action="{{ route('login.submit') }}" method="POST" novalidate>
                @csrf

                <div>
                    <label class="field-label" for="roleSelect">I am a</label>
                    <div class="field-input">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        {{-- Roles come from LoginPreviewController::LOGIN_ID_FIELDS, so new ones need no change here --}}
                        <select id="roleSelect" name="login_by" @error('login_by') aria-invalid="true" @enderror>
                            @foreach ($roles as $role)
                            <option value="{{ $role }}" @selected($selectedRole === $role)>{{ $role }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- School and trainer: email (schools may also use their user ID) and password --}}
                <div class="field-group" data-fields="staff" @if ($selectedRole === 'Parent') hidden @endif>
                    <div>
                        <label class="field-label" for="emailInput" data-staff-label>{{ $selectedRole === 'Trainer' ? 'Email address' : 'Email or user ID' }}</label>
                        <div class="field-input">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><path d="m22 6-10 7L2 6"/></svg>
                            <input type="{{ $selectedRole === 'Trainer' ? 'email' : 'text' }}" id="emailInput" name="email" value="{{ $staffLoginId }}" autocomplete="username" placeholder="{{ $selectedRole === 'Trainer' ? 'name@example.com' : 'principal@school.edu or user ID' }}" @error('email') aria-invalid="true" aria-describedby="emailError" @enderror @disabled($selectedRole === 'Parent')>
                        </div>
                        @error('email')<p class="field-error" id="emailError">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="field-label" for="passwordInput">Password</label>
                        <div class="field-input">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            <input type="password" id="passwordInput" name="password" class="has-toggle" autocomplete="current-password" placeholder="Your password" @error('password') aria-invalid="true" aria-describedby="passwordError" @enderror @disabled($selectedRole === 'Parent')>
                            <button type="button" class="password-toggle" data-password-toggle="passwordInput" aria-pressed="false" aria-label="Show password">
                                <svg class="icon-show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="icon-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.9 17.9A10.1 10.1 0 0 1 12 20c-7 0-11-8-11-8a18.5 18.5 0 0 1 5.1-5.9"/><path d="M9.9 4.2A9.1 9.1 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.2 3.2"/><path d="m1 1 22 22"/></svg>
                            </button>
                        </div>
                        @error('password')<p class="field-error" id="passwordError">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- Parent: the student's user ID and password --}}
                <div class="field-group" data-fields="parent" @unless ($selectedRole === 'Parent') hidden @endunless>
                    <div>
                        <label class="field-label" for="studentIdInput">User ID</label>
                        <div class="field-input">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <input type="text" id="studentIdInput" name="student_id" value="{{ $parentLoginId }}" autocomplete="username" placeholder="Your child's user ID" @error('student_id') aria-invalid="true" aria-describedby="studentIdError" @enderror @disabled($selectedRole !== 'Parent')>
                        </div>
                        @error('student_id')<p class="field-error" id="studentIdError">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="field-label" for="parentPasswordInput">Password</label>
                        <div class="field-input">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            <input type="password" id="parentPasswordInput" name="dob" class="has-toggle" autocomplete="current-password" placeholder="Your password" @error('dob') aria-invalid="true" aria-describedby="parentPasswordError" @enderror @disabled($selectedRole !== 'Parent')>
                            <button type="button" class="password-toggle" data-password-toggle="parentPasswordInput" aria-pressed="false" aria-label="Show password">
                                <svg class="icon-show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="icon-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.9 17.9A10.1 10.1 0 0 1 12 20c-7 0-11-8-11-8a18.5 18.5 0 0 1 5.1-5.9"/><path d="M9.9 4.2A9.1 9.1 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.2 3.2"/><path d="m1 1 22 22"/></svg>
                            </button>
                        </div>
                        @error('dob')<p class="field-error" id="parentPasswordError">{{ $message }}</p>@enderror
                    </div>
                </div>

                @if ($recaptchaSiteKey)
                {{-- Invisible reCAPTCHA: nothing to tick; the check runs when Sign in is pressed (script below) --}}
                <div class="g-recaptcha" data-sitekey="{{ $recaptchaSiteKey }}" data-size="invisible" data-callback="loginPreviewCaptchaDone" data-expired-callback="loginPreviewCaptchaExpired" data-error-callback="loginPreviewCaptchaFailed"></div>
                <p class="field-error" id="captchaError" role="alert" @unless ($errors->has('g-recaptcha-response')) hidden @endunless>{{ $errors->first('g-recaptcha-response') }}</p>
                @endif

                <div class="login-options">
                    <label class="remember"><input type="checkbox" name="remember" value="1" @checked(old('remember', $rememberedRole !== null))> Remember me</label>
                    <a class="login-link" href="{{ route('password.request') }}">Forgot password?</a>
                </div>

                <button type="submit" class="btn-signin" id="signInButton">
                    <span data-signin-text>Log in</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </button>

                @if ($recaptchaSiteKey)
                <p class="recaptcha-terms">Protected by reCAPTCHA. Google's <a href="https://policies.google.com/privacy" target="_blank" rel="noopener noreferrer">Privacy Policy</a> and <a href="https://policies.google.com/terms" target="_blank" rel="noopener noreferrer">Terms of Service</a> apply.</p>
                @endif

                {{-- Always shown, as on the live page. Google sign-in only accepts trainer accounts, so for
                     School or Parent a click explains that instead of leaving for Google. --}}
                <div class="google-block" data-google-block>
                    <div class="login-divider" aria-hidden="true">OR</div>
                    <a class="btn-google" href="{{ route('google.redirect', ['role_id' => 3]) }}" data-google-button aria-describedby="googleRoleNote">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M21.35 12.23c0-.74-.07-1.46-.19-2.14H12v4.05h5.24a4.48 4.48 0 0 1-1.94 2.94v2.75h3.14c1.84-1.69 2.91-4.19 2.91-7.6z"/>
                            <path fill="#34A853" d="M12 21.75c2.62 0 4.82-.87 6.43-2.35l-3.14-2.75c-.87.59-1.99.94-3.29.94-2.53 0-4.68-1.71-5.45-4.01H3.32v2.84A9.75 9.75 0 0 0 12 21.75z"/>
                            <path fill="#FBBC05" d="M6.55 13.58A5.86 5.86 0 0 1 6.24 12c0-.55.11-1.09.31-1.58V7.58H3.32A9.75 9.75 0 0 0 2.25 12c0 1.58.38 3.08 1.07 4.42l3.23-2.84z"/>
                            <path fill="#EA4335" d="M12 6.41c1.43 0 2.71.49 3.72 1.46l2.79-2.79A9.36 9.36 0 0 0 12 2.25a9.75 9.75 0 0 0-8.68 5.33l3.23 2.84C7.32 8.12 9.47 6.41 12 6.41z"/>
                        </svg>
                        Continue with Google
                    </a>
                    <p class="field-error google-role-note" id="googleRoleNote" role="alert" hidden>Continue with Google is for trainer accounts. Choose Trainer above, or log in with your email and password.</p>
                </div>

                <p class="login-help">Trouble logging in? Contact your school's GoForFit administrator.</p>
            </form>
            </div>

            <div class="login-powered login-powered--form" role="img" aria-label="Powered by Sequoia Fitness and Sports Technology">
                <span aria-hidden="true">Powered by</span>
                <img src="{{ asset('resources/images/sequoia-logo-transparent.png') }}" alt="">
            </div>
        </section>
    </main>

    <script>
        (() => {
            const form = document.getElementById('loginForm');
            const staffFields = form.querySelector('[data-fields="staff"]');
            const parentFields = form.querySelector('[data-fields="parent"]');
            const staffLabel = form.querySelector('[data-staff-label]');
            const emailInput = document.getElementById('emailInput');
            const googleButton = form.querySelector('[data-google-button]');
            const googleRoleNote = document.getElementById('googleRoleNote');
            const signInButton = document.getElementById('signInButton');

            /**
             * Shows the fields of the chosen role. Hidden fields are disabled so they aren't sent, and nothing
             * already typed is cleared.
             */
            const brandContent = @json($brandContent);
            const brandCopy = document.querySelector('[data-brand-copy]');

            /** Shows the left-section text for the chosen user type (general text for unlisted ones). */
            const showBrandContent = role => {
                const content = brandContent[role] ?? brandContent.default;

                brandCopy.querySelector('[data-brand="eyebrow"]').textContent = content.eyebrow;
                brandCopy.querySelector('[data-brand="title"]').textContent = content.title;
                brandCopy.querySelector('[data-brand="lead"]').textContent = content.lead;
                content.points.forEach(([label, detail], index) => {
                    brandCopy.querySelector(`[data-brand-point="${index}"]`).textContent = label;
                    brandCopy.querySelector(`[data-brand-detail="${index}"]`).textContent = detail ? ` · ${detail}` : '';
                });
                brandCopy.classList.remove('is-changing');
                void brandCopy.offsetWidth;
                brandCopy.classList.add('is-changing');
            };

            const showRole = role => {
                showBrandContent(role);
                const isParent = role === 'Parent';
                const isTrainer = role === 'Trainer';

                staffFields.hidden = isParent;
                parentFields.hidden = !isParent;
                staffFields.querySelectorAll('input').forEach(input => { input.disabled = isParent; });
                parentFields.querySelectorAll('input').forEach(input => { input.disabled = !isParent; });
                staffLabel.textContent = isTrainer ? 'Email address' : 'Email or user ID';
                emailInput.type = isTrainer ? 'email' : 'text';
                emailInput.placeholder = isTrainer ? 'name@example.com' : 'principal@school.edu or user ID';
                googleRoleNote.hidden = true;
            };

            const roleSelect = document.getElementById('roleSelect');

            roleSelect.addEventListener('change', () => showRole(roleSelect.value));

            /** Google sign-in only accepts trainers: for other roles, explain instead of leaving the page. */
            googleButton.addEventListener('click', event => {
                if (roleSelect.value !== 'Trainer') {
                    event.preventDefault();
                    googleRoleNote.hidden = false;
                }
            });

            document.querySelectorAll('[data-password-toggle]').forEach(button => {
                button.addEventListener('click', () => {
                    const input = document.getElementById(button.dataset.passwordToggle);
                    const isShown = input.type === 'text';

                    input.type = isShown ? 'password' : 'text';
                    button.setAttribute('aria-pressed', String(!isShown));
                    button.setAttribute('aria-label', isShown ? 'Show password' : 'Hide password');
                });
            });

            /*
             * Invisible reCAPTCHA: pressing Sign in first runs Google's check (a picture puzzle only for
             * suspicious visitors), then sends the form with Google's answer. If Google's script didn't load
             * (e.g. blocked), the form is sent as it is and the server refuses it with a clear message.
             */
            const captchaError = document.getElementById('captchaError');
            const signInText = signInButton.querySelector('[data-signin-text]');
            const setSigningIn = isSigningIn => {
                signInButton.disabled = isSigningIn;
                signInText.textContent = isSigningIn ? 'Logging in…' : 'Log in';
            };
            const showCaptchaError = message => {
                setSigningIn(false);
                if (captchaError) {
                    captchaError.textContent = message;
                    captchaError.hidden = false;
                }
            };
            const captchaReady = () => Boolean(captchaError && window.grecaptcha && typeof window.grecaptcha.execute === 'function');

            window.loginPreviewCaptchaDone = () => {
                if (captchaError) {
                    captchaError.hidden = true;
                }
                form.submit();
            };
            window.loginPreviewCaptchaExpired = () => {
                window.grecaptcha.reset();
                showCaptchaError('The security check took too long. Please press Log in again.');
            };
            window.loginPreviewCaptchaFailed = () => showCaptchaError('The security check could not load. Please check your connection and press Log in again.');

            form.addEventListener('submit', event => {
                setSigningIn(true);

                if (captchaReady() && window.grecaptcha.getResponse() === '') {
                    event.preventDefault();
                    window.grecaptcha.execute();
                }
            });

            window.addEventListener('pageshow', () => {
                setSigningIn(false);
                if (captchaReady()) {
                    window.grecaptcha.reset();
                }
            });
        })();
    </script>
</body>
</html>
