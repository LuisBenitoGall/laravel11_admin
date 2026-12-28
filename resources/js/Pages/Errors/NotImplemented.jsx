import React from 'react';
import { Head } from '@inertiajs/react';
import AdminAuthenticatedLayout from '@/Layouts/Admin/AdminAuthenticatedLayout';

export default function NotImplemented({ auth, message }) {
    return (
        <AdminAuthenticatedLayout user={auth.user} title="501" actions={[]}>
            <Head title={message} />
            <div className="text-center py-5">
                <h1 className="display-1 text-danger">501</h1>
                <h2 className="mb-4">{message}</h2>
            </div>
        </AdminAuthenticatedLayout>
    );
}
