import React from 'react'

import './CenteredContainer.scss'

const CenteredContainer: React.FC<{ children?: React.ReactNode }> = ({ children }) => (
  <div className="tr-wc-centeredContainer">{children}</div>
)

export default CenteredContainer
