This system needs to have an admin login page that allows the administrators to
log into the system, that implies we need to remove the current auto user in the
database actions and replace it wit the loged user in turn.

Also is needed to keep in mind that this admin login will serve as resindent
login too in the future, to create a dashboard that allows the residents to see
their debts, payments and other infermation related to their building, unit or
comunity.

this new login need to send to a new dashboard page where the current receipt
creation needs to be available in order to keep the current functionality.

**Important**: this task needs to preserve the current functionality expanding
it to use admin accounts.

# Acceptance Criteria
- [ ] Create an admin login page that allows administrators to log into the system.
- [ ] Remove the current auto user in the database actions and replace it with the logged user
- [ ] Ensure that the admin login page is secure and follows best practices for authentication.
- [ ] Prepare the system for future expansion to include resident login and dashboard features.
- [ ] Ensure that the current receipt creation functionality is preserved and accessible from the new dashboard page.

Consider all this task are need to keep the current look and feel of the system.
