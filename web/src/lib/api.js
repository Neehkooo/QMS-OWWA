import { supabase } from './supabase'

async function rpc(fn, args) {
  try {
    const { data, error } = await supabase.rpc(fn, args || {})
    if (error) return { success: false, message: error.message, error: error.message }
    if (data === null || data === undefined) return { success: false, message: 'Empty response from the server.' }
    return data
  } catch (e) {
    return { success: false, message: e?.message || 'Network error. Check your internet connection.' }
  }
}

export const api = {
  // Portal
  getPortalState: () => rpc('qms_get_portal_state'),

  // Guard kiosk
  issueTicket: (payload) => rpc('qms_issue_ticket', { payload }),
  updateWaitingTicket: (payload) => rpc('qms_update_waiting_ticket', { payload }),

  // TV display
  getDisplayState: () => rpc('qms_get_display_state'),

  // Staff counters
  callNext: (counterId) => rpc('qms_call_next', { p_counter_id: Number(counterId) }),
  recall: (counterId) => rpc('qms_recall', { p_counter_id: Number(counterId) }),
  complete: (counterId) => rpc('qms_complete', { p_counter_id: Number(counterId) }),
  cancel: (counterId) => rpc('qms_cancel', { p_counter_id: Number(counterId) }),
  getStaffState: (counterId) => rpc('qms_get_staff_state', { p_counter_id: Number(counterId) }),
  getServiceCatalog: () => rpc('qms_get_service_catalog'),
  completeWithServices: (payload) => rpc('qms_complete_with_services', { payload }),

  // Duty officers and settings
  getDutyOfficers: () => rpc('qms_get_duty_officers'),
  setDutyOfficer: (counterId, name) =>
    rpc('qms_set_duty_officer', { p_counter_id: Number(counterId), p_name: name }),
  getSettings: () => rpc('qms_get_settings'),
  saveSetting: (key, value) => rpc('qms_save_setting', { p_key: key, p_value: value }),

  // Reports
  getAuditReports: (payload) => rpc('qms_get_audit_reports', { payload }),
  getPsdReport: (payload) => rpc('qms_get_psd_report', { payload }),

  // Admin
  admin: {
    status: () => rpc('qms_admin_status'),
    register: (payload) => rpc('qms_admin_register', { payload }),
    login: (payload) => rpc('qms_admin_login', { payload }),
    logout: (token) => rpc('qms_admin_logout', { p_token: token }),
    updateCredentials: (token, currentPassword, fullName, username, newPassword) =>
      rpc('qms_admin_update_credentials', {
        p_token: token,
        p_current_password: currentPassword,
        p_full_name: fullName,
        p_username: username,
        p_new_password: newPassword,
      }),
    stats: (token) => rpc('qms_admin_get_system_stats', { p_token: token }),
    resetToday: (token) => rpc('qms_admin_reset_today', { p_token: token }),
    clearTestData: (token) => rpc('qms_admin_clear_test_data', { p_token: token }),
    wipeAllData: (token, password) => rpc('qms_admin_wipe_all_data', { p_token: token, p_password: password }),
    resetDutyOfficers: (token) => rpc('qms_admin_reset_duty_officers', { p_token: token }),
    setDutyOfficer: (token, counterId, name) =>
      rpc('qms_admin_set_duty_officer', { p_token: token, p_counter_id: Number(counterId), p_name: name }),
    trigger8amReset: (token) => rpc('qms_admin_trigger_8am_reset', { p_token: token }),
    saveAutoReset: (token, enabled, time) =>
      rpc('qms_admin_save_auto_reset_settings', { p_token: token, p_enabled: enabled ? '1' : '0', p_time: time }),
    backup: (token) => rpc('qms_admin_backup', { p_token: token }),
    restore: (token, password, data) =>
      rpc('qms_admin_restore_backup', { p_token: token, p_password: password, p_data: data }),
    listBackups: (token) => rpc('qms_admin_list_backups', { p_token: token }),
    getBackup: (token, id) => rpc('qms_admin_get_backup', { p_token: token, p_id: Number(id) }),
    importDutyOfficers: (token, officers) =>
      rpc('qms_admin_import_duty_officers', { p_token: token, p_officers: officers }),
  },
}
