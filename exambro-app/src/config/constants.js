export const APP_CONFIG = {
  APP_NAME: 'Saduci Exambro',
  APP_VERSION: '1.2.0',
  DEFAULT_URL: 'https://asas.saduci.sch.id',
  ALLOWED_DOMAINS: ['asas.saduci.sch.id', 'saduci.sch.id'],
  MAX_TAB_VIOLATIONS: 3,
  HEARTBEAT_INTERVAL_MS: 30000,
  PROCTOR_TAP_COUNT: 5,
  ENDPOINTS: {
    INFO: '/exambro/info',
    VERIFY_EXIT: '/exambro/verify_exit',
    HEARTBEAT: '/exambro/heartbeat',
  },
  OFFLINE_BACKUP_CODES: {
    MASTER_EMERGENCY_CODE: 'SADUCI-EMERGENCY-2026',
    QUICK_NUMERIC_PIN: '992811',
    SECONDARY_OFFLINE_CODE: 'PASSOFFLINE99',
    DAILY_CODE_PREFIX: 'SDC',
  },
};
