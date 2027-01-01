import ReusableModal from '@/Components/modals/ModalTemplate';

export default function GoogleCalendarModal({ calendar }) {
    const { connected, lastSync, email, gmail, busy, blocked, error, action, translate: __ } = calendar;
    const syncing = busy === 'sync';

    return (
        <ReusableModal
            show={calendar.show}
            onClose={calendar.close}
            title={__('google_calendar')}
            cancelText={__('cancelar')}
            onConfirm={calendar.toggle}
            confirmText={action.text}
            confirmIcon={action.icon}
            confirmClassName={connected ? 'btn-danger' : 'btn-primary'}
            confirmLoading={busy === 'status' || busy === 'disconnect'}
            confirmDisabled={blocked}
            footerLeft={connected ? (
                <button type="button" className="btn btn-outline-primary btn-sm" onClick={calendar.sync} disabled={blocked}>
                    {syncing ? (
                        <>
                            <span className="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true" />
                            {__('google_processing')}
                        </>
                    ) : (
                        <>
                            <i className="la la-sync me-1" />
                            {__('google_sync_now')}
                        </>
                    )}
                </button>
            ) : null}
        >
            <div className="mb-3">
                {connected !== null && (
                    <div className={`alert ${connected ? 'alert-success' : 'alert-secondary'} mb-2 mx-0`}>
                        <i className={`la ${connected ? 'la-check-circle' : 'la-info-circle'}`}></i>{' '}
                        {connected ? __('google_conectado') : __('google_no_conectado')}
                    </div>
                )}
                {error && <div className="alert alert-warning mx-0" role="alert">{__(error)}</div>}
                {lastSync && <div className="text-muted small">{__('google_last_sync')}: {lastSync}</div>}
            </div>

            <div className="mb-3">
                <label className="form-label">{__('email')}</label>
                <input
                    type="email"
                    className="form-control"
                    value={email}
                    onChange={event => calendar.setEmail(event.target.value)}
                    placeholder={__('email_google_placeholder')}
                    disabled={gmail}
                />
                <div className="form-text">
                    {gmail ? __('email_autocompletado_gmail') : __('email_google_info')}
                </div>
            </div>
        </ReusableModal>
    );
}
