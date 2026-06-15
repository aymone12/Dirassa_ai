import { useState } from 'react';

function validateValues(values, validationSchema = {}) {
    return Object.entries(validationSchema).reduce((errors, [field, validator]) => {
        const result = validator(values[field], values);

        if (result) {
            errors[field] = result;
        }

        return errors;
    }, {});
}

export default function useForm(initialValues = {}, validationSchema = {}, onSubmit) {
    const [values, setValues] = useState(initialValues);
    const [errors, setErrors] = useState({});
    const [isSubmitting, setIsSubmitting] = useState(false);

    const handleChange = (event) => {
        const { name, value, type, checked } = event.target;
        setValues((current) => ({
            ...current,
            [name]: type === 'checkbox' ? checked : value,
        }));
    };

    const handleBlur = (event) => {
        const { name } = event.target;
        const validator = validationSchema[name];

        if (!validator) {
            return;
        }

        const message = validator(values[name], values);
        setErrors((current) => {
            const next = { ...current };
            if (message) {
                next[name] = message;
            } else {
                delete next[name];
            }
            return next;
        });
    };

    const handleSubmit = (event) => {
        event?.preventDefault();

        return (async () => {
            const validationErrors = validateValues(values, validationSchema);
            setErrors(validationErrors);

            if (Object.keys(validationErrors).length > 0) {
                return null;
            }

            setIsSubmitting(true);
            try {
                return await onSubmit?.(values);
            } finally {
                setIsSubmitting(false);
            }
        })();
    };

    const reset = (nextValues = initialValues) => {
        setValues(nextValues);
        setErrors({});
        setIsSubmitting(false);
    };

    return {
        values,
        errors,
        isSubmitting,
        handleChange,
        handleBlur,
        handleSubmit,
        reset,
    };
}


