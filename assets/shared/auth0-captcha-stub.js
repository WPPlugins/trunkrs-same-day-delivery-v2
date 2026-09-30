/**
 * Replaces auth0-js' web-auth/captcha module at build time (see webpack.config.js).
 *
 * The plugin only uses the hosted Auth0 login page (WebAuth.popup.authorize) and
 * never renders an embedded captcha. The original module can load captcha widgets
 * from third-party CDNs, which is not allowed in a wordpress.org plugin, so it is
 * left out of the bundle.
 */
const Flow = {
  DEFAULT: 'default',
  PASSWORDLESS: 'allow_passwordless',
  PASSWORD_RESET: 'password_reset',
  SIGNUP: 'allow_signup',
}

function render() {
  throw new Error('Embedded captcha is not available in this plugin.')
}

export default { Flow, render }
