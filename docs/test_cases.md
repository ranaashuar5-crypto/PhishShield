# Functional Test Cases

| ID | Feature | Test | Expected result |
|---|---|---|---|
| T01 | Registration | Create a user with a valid unique email and strong password | Account is created and can sign in |
| T02 | Registration validation | Submit an invalid email or weak password | Validation message appears and no account is created |
| T03 | Login | Sign in with correct active-user credentials | Dashboard opens and last-login time updates |
| T04 | Account status | Deactivate a user as administrator | User can no longer sign in |
| T05 | Email analysis | Submit an urgent credential-request email | A risk result, evidence and recommendations appear |
| T06 | URL analysis | Submit an IP-address login URL | The IP-address signal is highlighted and risk increases |
| T07 | Privacy | Complete an analysis and inspect the database | Only preview, hash and result are stored, not full content |
| T08 | History access | User tries to open another user's result ID | Record is not returned |
| T09 | Training | Read a module and submit all quiz answers | Attempt and percentage are stored |
| T10 | Progress | Score at least 70% | Module is marked complete and best score updates |
| T11 | Retake | Retake with a lower score | Attempt count increases and best score remains unchanged |
| T12 | Admin module | Create, edit and disable a training module | Changes appear in the administrator list and user visibility follows status |
| T13 | CSRF | Submit a state-changing form without the token | Request is rejected with status 419 |
| T14 | AI outage | Stop the Python service and analyse content | PHP fallback returns a labelled result |
| T15 | Responsive navigation | Open the site below 900 px width | Sidebar is hidden and opens with the menu button |

## Automated checks

- Run `python -m unittest discover -s ai_service/tests` for URL feature tests.
- Run PHP syntax checks using `php -l filename.php` or the supplied development command in the project documentation.
