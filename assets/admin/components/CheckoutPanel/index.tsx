import React from 'react'

import Switch from '../Switch'
import Panel from '../Panel'
import { t } from '../../../shared/i18n'

import './CheckoutPanel.scss'

interface CheckoutPanelProps {
  useBigText: boolean
  darkLogo: boolean
  cartUseDarkLogo: boolean
  checkoutUseDarkLogo: boolean
  cartTextColor: string
  checkoutTextColor: string
  tntEmailLinks: boolean
  tntAccountActions: boolean
  onUseBigTextChanged: () => void | Promise<void>
  onDarkLogoChanged: () => void | Promise<void>
  onCartDarkLogoChanged: () => void | Promise<void>
  onCheckoutDarkLogoChanged: () => void | Promise<void>
  onCartTextColorSaved: (value: string) => void | Promise<void>
  onCheckoutTextColorSaved: (value: string) => void | Promise<void>
  onTntEmailLinksChanged: () => void | Promise<void>
  onTntAccountActionsChanged: () => void | Promise<void>
}

const ColorRow: React.FC<{
  label: string
  value: string
  onSave: (v: string) => void | Promise<void>
}> = ({ label, value, onSave }) => {
  const [local, setLocal] = React.useState(value)

  React.useEffect(() => { setLocal(value) }, [value])

  return (
    <div className="tr-wc-colorRow">
      <span className="tr-wc-colorLabel">{label}</span>
      <div className="tr-wc-colorInputs">
        <input
          type="color"
          value={local}
          onChange={(e) => setLocal(e.target.value)}
        />
        <input
          type="text"
          className="tr-wc-colorText"
          value={local}
          maxLength={7}
          onChange={(e) => setLocal(e.target.value)}
        />
        <button
          type="button"
          className="button button-secondary tr-wc-colorSave"
          onClick={() => onSave(local)}
        >
          {t('visual.colorSave')}
        </button>
      </div>
    </div>
  )
}

const CheckoutPanel: React.FC<CheckoutPanelProps> = ({
  useBigText,
  cartUseDarkLogo,
  checkoutUseDarkLogo,
  cartTextColor,
  checkoutTextColor,
  tntEmailLinks,
  tntAccountActions,
  onUseBigTextChanged,
  onCartDarkLogoChanged,
  onCheckoutDarkLogoChanged,
  onCartTextColorSaved,
  onCheckoutTextColorSaved,
  onTntEmailLinksChanged,
  onTntAccountActionsChanged,
}) => {
  return (
    <Panel title={t('visual.title')} description={t('visual.panelDesc')}>
      <ul className="tr-wc-settingsList">
        <li className="tr-wc-visualSection">
          <h5 className="tr-wc-visualSectionTitle">{t('visual.cartSection')}</h5>
          <Switch checked={cartUseDarkLogo} onChange={onCartDarkLogoChanged}>
            <h4 className="tr-wc-switchLabel">{t('visual.darkLogoCart')}</h4>
          </Switch>
          <ColorRow
            label={t('visual.textColorCart')}
            value={cartTextColor}
            onSave={onCartTextColorSaved}
          />
        </li>

        <li className="tr-wc-visualSection">
          <h5 className="tr-wc-visualSectionTitle">{t('visual.checkoutSection')}</h5>
          <Switch checked={checkoutUseDarkLogo} onChange={onCheckoutDarkLogoChanged}>
            <h4 className="tr-wc-switchLabel">{t('visual.darkLogoCheckout')}</h4>
          </Switch>
          <ColorRow
            label={t('visual.textColorCheckout')}
            value={checkoutTextColor}
            onSave={onCheckoutTextColorSaved}
          />
        </li>

        <li>
          <Switch checked={useBigText} onChange={onUseBigTextChanged}>
            <h4 className="tr-wc-switchLabel">
              {t('visual.bigText')}
            </h4>
          </Switch>
        </li>

        <li>
          <Switch checked={tntEmailLinks} onChange={onTntEmailLinksChanged}>
            <h4 className="tr-wc-switchLabel">
              {t('visual.emailLinks')}
            </h4>
          </Switch>
        </li>

        <li>
          <Switch
            checked={tntAccountActions}
            onChange={onTntAccountActionsChanged}
          >
            <h4 className="tr-wc-switchLabel">
              {t('visual.accountActions')}
            </h4>
          </Switch>
        </li>
      </ul>
    </Panel>
  )
}

export default CheckoutPanel
