import { useForm } from '@inertiajs/react';

import type { CareerOption } from '@/components/admin/application-form';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';

interface OnboardingApplicantForm {
    first_name: string;
    last_name: string;
    email: string;
    phone: string;
    position_id: string;
    hourly_rate: string;
    start_date: string;
    sin_number: string;
    note: string;
}

/**
 * Adds someone already onboarding on the clinic's old system. They skip the
 * career form, interview and offer: the server creates their application at
 * onboarding, opens their portal account and emails their login details
 * with the documents to upload.
 */
export default function AddOnboardingApplicantModal({
    careers,
    isOpen,
    onClose,
}: {
    careers: CareerOption[];
    isOpen: boolean;
    onClose: () => void;
}) {
    const { data, setData, post, processing, errors, reset, clearErrors } =
        useForm<OnboardingApplicantForm>({
            first_name: '',
            last_name: '',
            email: '',
            phone: '',
            position_id: '',
            hourly_rate: '',
            start_date: '',
            sin_number: '',
            note: '',
        });

    const closeAndReset = () => {
        reset();
        clearErrors();
        onClose();
    };

    const submit = () => {
        post('/admin/applications/onboarding', {
            preserveScroll: true,
            onSuccess: closeAndReset,
        });
    };

    const field = (
        name: keyof OnboardingApplicantForm,
        label: string,
        props: React.ComponentProps<typeof Input> = {},
    ) => (
        <div>
            <Label htmlFor={`onboarding-applicant-${name}`}>{label}</Label>
            <Input
                id={`onboarding-applicant-${name}`}
                value={data[name]}
                onChange={(event) => setData(name, event.target.value)}
                className="mt-2 rounded-[10px]"
                {...props}
            />
            {errors[name] && (
                <p className="mt-1 text-sm text-red-600">{errors[name]}</p>
            )}
        </div>
    );

    return (
        <Dialog open={isOpen} onOpenChange={(open) => !open && closeAndReset()}>
            <DialogContent className="max-h-[90vh] w-full max-w-xl overflow-y-auto p-6">
                <DialogHeader>
                    <DialogTitle className="text-xl font-bold">
                        Add Onboarding Applicant
                    </DialogTitle>
                    <DialogDescription>
                        For someone already onboarding on the old system. They
                        skip the application form and offer letter, get a portal
                        account, and are emailed their login details and the
                        documents to upload.
                    </DialogDescription>
                </DialogHeader>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    {field('first_name', 'First Name *')}
                    {field('last_name', 'Last Name *')}
                    {field('email', 'Email *', { type: 'email' })}
                    {field('phone', 'Phone *', { type: 'tel' })}

                    <div className="sm:col-span-2">
                        <Label htmlFor="onboarding-applicant-position">
                            Position *
                        </Label>
                        <Select
                            value={data.position_id}
                            onValueChange={(value) =>
                                setData('position_id', value)
                            }
                        >
                            <SelectTrigger
                                id="onboarding-applicant-position"
                                className="mt-2 rounded-[10px]"
                            >
                                <SelectValue placeholder="Choose a position" />
                            </SelectTrigger>
                            <SelectContent>
                                {careers.map((career) => (
                                    <SelectItem
                                        key={career.id}
                                        value={String(career.id)}
                                    >
                                        {career.position}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        {errors.position_id && (
                            <p className="mt-1 text-sm text-red-600">
                                {errors.position_id}
                            </p>
                        )}
                    </div>

                    {field('hourly_rate', 'Hourly Rate (CAD) *', {
                        type: 'number',
                        min: 0,
                        step: '0.01',
                    })}
                    {field('start_date', 'Start Date', { type: 'date' })}

                    <div className="sm:col-span-2">
                        {field('sin_number', 'SIN', {
                            inputMode: 'numeric',
                            autoComplete: 'off',
                            maxLength: 11,
                            placeholder: 'Leave blank to have them enter it',
                        })}
                    </div>

                    <div className="sm:col-span-2">
                        <Label htmlFor="onboarding-applicant-note">Note</Label>
                        <Textarea
                            id="onboarding-applicant-note"
                            value={data.note}
                            onChange={(event) =>
                                setData('note', event.target.value)
                            }
                            placeholder="Anything to keep from the old system"
                            className="mt-2 rounded-[10px]"
                        />
                        {errors.note && (
                            <p className="mt-1 text-sm text-red-600">
                                {errors.note}
                            </p>
                        )}
                    </div>
                </div>

                <DialogFooter className="mt-6">
                    <Button
                        variant="outline"
                        className="rounded-[10px]"
                        onClick={closeAndReset}
                    >
                        Cancel
                    </Button>
                    <Button
                        className="rounded-[10px]"
                        onClick={submit}
                        disabled={processing}
                    >
                        Add and Send Login
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
