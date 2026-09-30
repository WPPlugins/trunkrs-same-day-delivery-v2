export interface Auth0Config {
  domain: string
  clientId: string
  audience: string
  redirectUrl: string
  /** Portal REST API base URL (used for /integrations registration) */
  portalBaseUrl: string
  /** Portal backend API base URL (used to fetch merchant API key) */
  portalApiBaseUrl: string
  /** Portal frontend URL (used to build manage links) */
  portalFrontendUrl: string
}

const constants = {
  auth0: {
    production: {
      domain: 'trunkrs.eu.auth0.com',
      clientId: 'hvK6Wu7K57yfp2mYsgMIRNNsOKkSYmDi',
      audience: 'api.portal.trunkrs.app',
      redirectUrl: 'https://portal.trunkrs.app/register/integration',
      portalBaseUrl: 'https://shipping.trunkrs.app',
      portalApiBaseUrl: 'https://api.portal.trunkrs.app',
      portalFrontendUrl: 'https://portal.trunkrs.app',
    } as Auth0Config,
  },
}

export default constants
