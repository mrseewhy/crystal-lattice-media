import { useState } from "react";
import { submitContact } from "../../api/contacts";
import { contactSchema } from "../../validation/contact";
import type { ContactField } from "../../validation/contact";
import { FormValidationError, issueFields, useForm } from "../../forms/useForm";
import { FieldError, Form, FormFeedback, SuccessMessage } from "../forms/Form";

export default function ContactForm({
  subject = "",
  service = false,
}: {
  subject?: string;
  service?: boolean;
}) {
  const form = useForm();
  const { busy: loading } = form;
  const [sent, setSent] = useState(false);
  async function handleSubmit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const fields = new FormData(event.currentTarget);
    await form.submit(async () => {
      const data = Object.fromEntries(
        ["name", "email", "phone", "interest", "message"].map((name) => [
          name,
          String(fields.get(name) ?? ""),
        ]),
      );
      const website = String(fields.get("website") ?? "");
      if (website)
        throw new Error("Please reload the form and enter your details again.");
      const parsed = contactSchema.safeParse({ ...data, website });
      if (!parsed.success)
        throw new FormValidationError(issueFields(parsed.error.issues));
      await submitContact({ ...parsed.data, subject });
      setSent(true);
    });
  }
  if (sent)
    return (
      <SuccessMessage title="Thank you for getting in touch!">
        Your enquiry has been received. Our team will be in touch.
      </SuccessMessage>
    );
  const errorFor = (name: ContactField) => (
    <FieldError state={form} name={name} />
  );
  const accessibility = form.attributes;
  const field =
    "mt-2 w-full rounded-lg border border-stone-300 bg-white px-4 py-3 text-sm outline-none focus:border-[#681287] focus:ring-2 focus:ring-purple-100";
  return (
    <Form state={form} onSubmit={handleSubmit} className="space-y-5">
      <div
        aria-hidden="true"
        className="absolute -left-[10000px] size-px overflow-hidden"
      >
        <label htmlFor="contact-reference-check">Leave this field empty</label>
        <input
          key="contact-reference-check"
          defaultValue=""
          id="contact-reference-check"
          name="website"
          type="text"
          tabIndex={-1}
          autoComplete="off"
          data-lpignore="true"
          data-1p-ignore
          data-bwignore="true"
        />
      </div>
      <fieldset disabled={loading} className="space-y-5">
        <div className="grid gap-5 sm:grid-cols-2">
          <label className="text-sm font-medium">
            Full name
            <input
              name="name"
              {...accessibility("name")}
              autoComplete="name"
              required
              maxLength={100}
              placeholder="Your full name"
              className={field}
            />
            {errorFor("name")}
          </label>
          <label className="text-sm font-medium">
            Email address
            <input
              name="email"
              {...accessibility("email")}
              type="email"
              autoComplete="email"
              required
              maxLength={254}
              placeholder="you@example.com"
              className={field}
            />
            {errorFor("email")}
          </label>
        </div>
        <div className="grid gap-5 sm:grid-cols-2">
          <label className="text-sm font-medium">
            Phone <span className="text-stone-600">(optional)</span>
            <input
              name="phone"
              {...accessibility("phone")}
              type="tel"
              autoComplete="tel"
              maxLength={30}
              placeholder="Your phone number"
              className={field}
            />
            {errorFor("phone")}
          </label>
          <label className="text-sm font-medium">
            I'm interested in
            <select
              defaultValue={
                subject
                  ? service
                    ? "Service enquiry"
                    : "Programme enquiry"
                  : "General enquiry"
              }
              required
              name="interest"
              {...accessibility("interest")}
              className={field}
            >
              <option>Programme enquiry</option>
              <option>Service enquiry</option>

              <option>General enquiry</option>
            </select>
            {errorFor("interest")}
          </label>
        </div>
        <label className="block text-sm font-medium">
          Your message
          <textarea
            name="message"
            {...accessibility("message")}
            required
            minLength={10}
            maxLength={5000}
            rows={4}
            placeholder="Tell us a little about what you're looking for…"
            className={`${field} resize-y`}
          />
          {errorFor("message")}
        </label>
        <button
          type="submit"
          disabled={loading}
          className="flex w-full items-center justify-center rounded-lg bg-[#681287] px-5 py-3.5 text-sm font-medium text-white transition hover:bg-[#49105d]"
        >
          {loading ? "Sending…" : "Send enquiry"}
        </button>
      </fieldset>
      <FormFeedback state={form} />
    </Form>
  );
}
