import React from 'react'
import { Auth0Error, Auth0Result, WebAuth } from 'auth0-js'
import clsx from 'clsx'

import Trunkrs from '../../../shared/components/vectors/Trunkrs'
import Button from '../Button'
import CircularProgress from '../CircularProgress'
import { Auth0Config } from '../../../shared/constants'
import { t } from '../../../shared/i18n'

import './ConnectButton.scss'

const orgEventType = 'ORG_ID_RECEIVED'

export interface LoginResult {
  organizationId: string
  accessToken: string
  portalBaseUrl: string
  portalApiBaseUrl: string
  portalFrontendUrl: string
}

interface ConnectButtonProps {
  auth0Config: Auth0Config
  label: string
  className?: string
  loading?: boolean
  onLoginDone?: (result: LoginResult) => void | Promise<void>
}

const ConnectButton: React.FC<ConnectButtonProps> = ({
  auth0Config,
  label,
  className,
  loading,
  onLoginDone,
}) => {
  const orgIdRef = React.useRef<string>()

  const handleOrgIdReceived = React.useCallback((event: MessageEvent) => {
    const { type, organizationId } = event.data
    if (type === orgEventType) {
      orgIdRef.current = organizationId
    }
  }, [])

  const handleAuthorizeDone = React.useCallback(
    (error: null | Auth0Error, result: Auth0Result) => {
      window.removeEventListener('message', handleOrgIdReceived)

      if (error) {
        console.error(error)
        return
      }

      onLoginDone?.call(null, {
        organizationId: orgIdRef.current as string,
        accessToken: result.accessToken as string,
        portalBaseUrl: auth0Config.portalBaseUrl,
        portalApiBaseUrl: auth0Config.portalApiBaseUrl,
        portalFrontendUrl: auth0Config.portalFrontendUrl,
      })
    },
    [auth0Config.portalBaseUrl, handleOrgIdReceived, onLoginDone],
  )

  const handleStartConnection = React.useCallback(() => {
    const state = btoa(JSON.stringify({ origin: window.location.origin }))
    const authClient = new WebAuth({
      domain: auth0Config.domain,
      clientID: auth0Config.clientId,
      audience: auth0Config.audience,
      state,
      redirectUri: auth0Config.redirectUrl,
    })

    authClient.popup.authorize(
      {
        domain: auth0Config.domain,
        clientId: auth0Config.clientId,
        audience: auth0Config.audience,
        redirectUri: auth0Config.redirectUrl,
        responseType: 'token',
      },
      handleAuthorizeDone,
    )

    window.removeEventListener('message', handleOrgIdReceived)
    window.addEventListener('message', handleOrgIdReceived)
  }, [auth0Config, handleAuthorizeDone, handleOrgIdReceived])

  return (
    <Button
      color="green"
      disabled={loading}
      className={clsx('tr-wc-connectButton', className)}
      onClick={handleStartConnection}
    >
      {!loading ? (
        <Trunkrs className="tr-wc-logo" variant="indigo" />
      ) : (
        <CircularProgress size={32} thickness={2} />
      )}

      <p className="tr-wc-buttonText">{loading ? t('connection.connecting') : label}</p>
    </Button>
  )
}

export default ConnectButton
