Date: 03-12-2026 

=> Updated the wishlist page design and layout.
=> Improved the responsive design of the cart page.
=> Fixed the active state styling of action buttons.
=> Updated the filter section design for mobile view.


Date: 04-12-2026

- Fixed the login redirection issue after successful authentication.
- Redirect users to the homepage after login when they access the login page directly.
- If users log in from a specific page, keep them on the same page.
- Display a success notification after login without unnecessary page redirection.
Commit Message
Fix login redirection and add success notification
- Added a custom 1440px responsive breakpoint in the Shopware theme.
- Updated the product listing grid columns below 1440px when .zanders-sidebar-col--right is present
- Updated the cart page quantity input box design


overrides.scss
Cleaned $grid-breakpoints to use only the 6 standard Shopware / Bootstrap 5 breakpoint keys (xs, sm, md, lg, xl, xxl) with xxl: 1440px and !default (removed non-standard mb and custom keys that broke Shopware's --sw-current-breakpoint / ViewportDetection above 1600px).
Now @include media-breakpoint-up(xxl) targets >= 1440px and @include media-breakpoint-down(xl) targets < 1440px (<= 1439.98px).
base.scss
Replaced the hardcoded @media (min-width: 992px) and (max-width: 1399.98px) rule for .is-act-home .content-main > .flashbags.container by moving it into @include media-breakpoint-down(xl) so it automatically uses the 1440px (xxl) boundary.