# Application payment split

Applicants pay NGN 11,000: NGN 10,000 for the application and NGN 1,000 for administration. All API amounts are in kobo.

Create and verify the second bank account as a Paystack subaccount under the existing merchant account. Configure its code in the server environment:

```dotenv
PAYSTACK_ADMIN_SUBACCOUNT=ACCT_your_verified_subaccount_code
```

Use a test subaccount with test keys and a live subaccount with live keys. Keep the existing main settlement account. After changing the environment, refresh Laravel's configuration cache with `php artisan config:cache` on the deployment server.

Checkout sends `amount=1100000`, `transaction_charge=1000000`, the configured `subaccount`, and `bearer=subaccount`. Paystack reserves NGN 10,000 for the main account and deducts its fee for the entire transaction from the subaccount's NGN 1,000 share. The subaccount receives the remainder. Its share must cover Paystack's applicable fee; an insufficient share is rejected by Paystack.

An absent or malformed subaccount code blocks checkout instead of collecting an unsplit payment. No new keys or bank details are required in browser code.

Before live rollout, make a test-mode application purchase and verify the amount, main-account share, subaccount share, and fee bearer in Paystack. Confirm the application is created after successful verification and the receipt displays the breakdown. Check failed/cancelled payments as well. Automated tests mock Paystack and do not validate actual settlement.

Reference: https://paystack.com/docs/payments/split-payments/

## Confirmation fees

Confirmation checkout adds the configured confirmation fee and administration fee. It sends the confirmation fee as `transaction_charge` and uses the same `PAYSTACK_ADMIN_SUBACCOUNT` and `bearer=subaccount` as application checkout. The school receives the confirmation fee and the company receives the remainder of the administration fee after Paystack deducts its fee.

## School fees

Under **Application control → Payment Fees → School Fees**, enter the tuition amount, the full payment charge, and the charge per instalment. Each charge is the amount to add to the student's tuition payment. Set it high enough to cover Paystack's fee and the company's share.

The school is the main Paystack payout account. Checkout sends the tuition portion as `transaction_charge` and sets `bearer=subaccount`. Paystack pays the full tuition portion to the school, deducts its fee from the configured charge, and settles the balance to the company subaccount.

Turn off **Pass fees to customers** in the tuition Paystack dashboard so checkout uses the total set by the portal. Verify the company's bank account before setting its subaccount code.

```dotenv
PAYSTACK_TUITION_COMPANY_SUBACCOUNT=ACCT_your_verified_company_code
PAYSTACK_TUITION_PASS_FEES=false
```

For a shared Paystack account, the portal uses `PAYSTACK_ADMIN_SUBACCOUNT` when the tuition subaccount is blank. For a separate tuition Paystack business, set `PAYSTACK_TUITION_SECRET_KEY` and the tuition company subaccount from that business.

Apply the tuition fee migration before enabling new checkouts. Refresh the Laravel configuration cache after changing the environment. Use Paystack test mode to check that the student pays tuition plus the saved charge and the school receives the full tuition portion. [Paystack's customer fee settings](https://support.paystack.com/en/articles/2130306) and [fixed splits with a subaccount](https://paystack.com/docs/payments/split-payments/)

## Rechecking payments

Run `php artisan migrate` before deploying the payment-history recheck feature. Admins with payment-history access and signed-in applicants can use **Recheck all pending payments** in payment history. Admins recheck the selected academic session; applicants recheck only their own records. The action includes payments hidden by filters or pagination and runs while the page remains open. Its summary reports payments that remain pending and verification errors.

New application-fee attempts are saved before checkout, so an admin can recheck them even if the applicant never returns from Paystack. Before an account exists, only an admin can access the attempt. A verified successful attempt creates the applicant account and sends the registration email. If email delivery fails or the email already belongs to an account, contact support rather than paying again. Earlier application attempts that were never saved cannot be recovered from this list.

Confirmation and school fees are rechecked using their recorded references; school fees use the configured tuition Paystack account when applicable. A pending response stays pending. Gateway failures, mismatched transaction details, and reported reversals require investigation and do not silently mark a payment as paid. Rechecking a confirmation fee does not itself confirm admission.
