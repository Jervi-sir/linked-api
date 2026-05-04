import { Head, Link } from '@inertiajs/react';
import DoctorController from '@/actions/App/Http/Controllers/Admin/DoctorController';
import { AdminStatCard } from '@/components/admin/admin-stat-card';
import { AdminStatusBadge } from '@/components/admin/admin-status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { edit as doctorsEdit, index as doctorsIndex } from '@/routes/admin/doctors';

type Props = {
    doctor: {
        id: number;
        full_name: string | null;
        email: string | null;
        phone: string | null;
        speciality: string | null;
        license_number: string | null;
        years_experience: string | null;
        phone_public: string | null;
        bio: string | null;
        address: string | null;
        city: string | null;
        rating: string;
        reviews_count: number;
        is_available: boolean;
        moderation_status: string;
        qualifications: Array<{ title: string | null; institution: string | null; year: number | null }>;
        schedules: Array<{ day_of_week: number; start_time: string | null; end_time: string | null; is_active: boolean }>;
    };
    patients: Array<{ id: number; full_name: string; email: string; last_visit: string; visits_count: number }>;
    stats: Record<string, number>;
};

const days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

export default function DoctorShow({ doctor, patients, stats }: Props) {
    return (
        <>
            <Head title={doctor.full_name ?? 'Doctor'} />

            <div className="space-y-8">
                <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div className="space-y-2">
                        <p className="text-sm uppercase tracking-[0.22em] text-muted-foreground">Doctor profile</p>
                        <h1 className="text-3xl font-semibold tracking-tight">{doctor.full_name}</h1>
                        <div className="flex flex-wrap items-center gap-2">
                            <AdminStatusBadge value={doctor.moderation_status} />
                            <AdminStatusBadge value={doctor.is_available ? 'approved' : 'pending'} />
                            {doctor.speciality ? <span className="text-sm text-muted-foreground">{doctor.speciality}</span> : null}
                        </div>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link href={doctorsEdit(doctor.id)}>Edit profile</Link>
                        </Button>
                        <form {...DoctorController.approve.form(doctor.id)}>
                            <Button type="submit">Approve</Button>
                        </form>
                        <form {...DoctorController.reject.form(doctor.id)}>
                            <Button type="submit" variant="destructive">Reject</Button>
                        </form>
                    </div>
                </div>

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <AdminStatCard label="Total bookings" value={stats.total_bookings} />
                    <AdminStatCard label="Completed visits" value={stats.completed_bookings} />
                    <AdminStatCard label="Unique patients" value={stats.unique_patients} />
                    <AdminStatCard label="Medical records" value={stats.medical_records} />
                </div>

                <div className="grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
                    <Card className="rounded-3xl py-5">
                        <CardHeader className="px-5">
                            <CardTitle>Profile details</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4 px-5 sm:grid-cols-2">
                            <Detail label="Email" value={doctor.email} />
                            <Detail label="Phone" value={doctor.phone} />
                            <Detail label="Public phone" value={doctor.phone_public} />
                            <Detail label="License" value={doctor.license_number} />
                            <Detail label="Experience" value={doctor.years_experience ? `${doctor.years_experience} years` : null} />
                            <Detail label="City" value={doctor.city} />
                            <Detail label="Rating" value={`${doctor.rating} / 5`} />
                            <Detail label="Reviews" value={String(doctor.reviews_count)} />
                            <div className="sm:col-span-2">
                                <p className="text-xs uppercase tracking-[0.22em] text-muted-foreground">Bio</p>
                                <p className="mt-2 text-sm leading-6">{doctor.bio ?? '-'}</p>
                            </div>
                            <div className="sm:col-span-2">
                                <p className="text-xs uppercase tracking-[0.22em] text-muted-foreground">Address</p>
                                <p className="mt-2 text-sm leading-6">{doctor.address ?? '-'}</p>
                            </div>
                        </CardContent>
                    </Card>

                    <div className="space-y-6">
                        <Card className="rounded-3xl py-5">
                            <CardHeader className="px-5">
                                <CardTitle>Qualifications</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-3 px-5">
                                {doctor.qualifications.map((qualification, index) => (
                                    <div key={`${qualification.title}-${index}`} className="rounded-2xl border border-border/70 p-4 text-sm">
                                        <p className="font-medium">{qualification.title ?? '-'}</p>
                                        <p className="text-muted-foreground">{qualification.institution ?? '-'}</p>
                                        <p className="mt-1 text-xs text-muted-foreground">{qualification.year ?? '-'}</p>
                                    </div>
                                ))}
                            </CardContent>
                        </Card>

                        <Card className="rounded-3xl py-5">
                            <CardHeader className="px-5">
                                <CardTitle>Weekly schedule</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-3 px-5">
                                {doctor.schedules.map((schedule, index) => (
                                    <div key={`${schedule.day_of_week}-${index}`} className="flex items-center justify-between rounded-2xl border border-border/70 px-4 py-3 text-sm">
                                        <span>{days[schedule.day_of_week] ?? `Day ${schedule.day_of_week}`}</span>
                                        <span className="text-muted-foreground">{schedule.start_time} - {schedule.end_time}</span>
                                    </div>
                                ))}
                            </CardContent>
                        </Card>
                    </div>
                </div>

                <Card className="rounded-3xl py-5">
                    <CardHeader className="flex flex-row items-center justify-between px-5">
                        <CardTitle>Patients who visited this doctor</CardTitle>
                        <Button variant="outline" asChild>
                            <Link href={doctorsIndex()}>Back to doctors</Link>
                        </Button>
                    </CardHeader>
                    <CardContent className="px-5">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Patient</TableHead>
                                    <TableHead>Email</TableHead>
                                    <TableHead>Last visit</TableHead>
                                    <TableHead>Visits</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {patients.map((patient) => (
                                    <TableRow key={patient.id}>
                                        <TableCell className="font-medium">{patient.full_name}</TableCell>
                                        <TableCell>{patient.email}</TableCell>
                                        <TableCell>{patient.last_visit}</TableCell>
                                        <TableCell>{patient.visits_count}</TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function Detail({ label, value }: { label: string; value: string | null }) {
    return (
        <div>
            <p className="text-xs uppercase tracking-[0.22em] text-muted-foreground">{label}</p>
            <p className="mt-2 text-sm">{value ?? '-'}</p>
        </div>
    );
}
