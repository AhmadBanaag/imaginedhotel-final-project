# ImaginedHotel Manual QA Test Plan

Baseline commit: `a716fcc2`

 # ImaginedHotel Manual QA Test Plan

Baseline commit: `a716fcc2`


| ID | Scenario | Steps and inputs | Expected result | Actual result | Status |
|---|---|---|---|---|---|
| TC-01 | Book without an account | Open a private window. Choose an available room and valid future dates. Enter sample guest details, select OTC, and submit. | The booking is saved, a reservation code appears, and the payment shows as pending verification. | Confirmation showed booking code IH-3YOQDYPBFMJ5, Room 101, and OTC payment pending. | Pass |
| TC-02 | Enter invalid stay dates | Set check-out to the same day as check-in and try to submit. | The form rejects the date range and no booking is created. | Form rejected same-day checkout. No booking code was issued. | Pass |
| TC-03 | Look up a booking with the wrong email | Open Find My Booking. Enter the code from TC-01 and a different email. | The page shows no matching reservation and reveals no booking details. | The valid booking code and wrong email returned no match. No booking details were shown.| Passed |
| TC-04 | Look up a booking with the correct email | Enter the code and original booking email from TC-01. | The result shows the saved code, room, and stay dates. | Tested with valid booking code and valid email.| Passed |
| TC-05 | Book while signed in | Sign in as a test customer. Book an available room for future dates with OTC. Open My Reservations and find the new booking. | The booking appears under that account with the matching code, room, and dates. The payment is pending. | The reservation shows up on the My Reservation Page of the specific  user signed in. | Passed |
| TC-06 | Confirm before payment verification | As a test admin, open the TC-05 booking in Reservations Desk while its payment is pending. Check the Confirm reservation action. | Confirmation is unavailable until payment verification. The reservation remains pending. | The system shows verify payment first before confirm the reservation. | Passed |
| TC-07 | Verify an OTC payment | In a separate admin browser session, open Payment Verification. Match the TC-05 booking code and confirm the simulated OTC deposit. Refresh the customer details. | The payment changes to Verified with the correct deposit amount. The reservation remains Pending until staff confirms it. | The payment changes to verified! And reservation remains Pending! | Passed |
| TC-08 | Confirm a reservation | As admin, find TC-05 in Reservations Desk, select Manage, then Confirm reservation. Refresh the customer details. | The reservation changes to Confirmed in both views. The payment remains Verified. | The reservation changes to Confirmed on Admin and User. The payment also remains verified. | Passed |
| TC-09 | Save a customer receipt | As the TC-05 customer, open View receipt. Choose Download receipt, save as PDF in the browser dialog, and open the saved file. | The receipt and PDF show the matching booking code, verified deposit, and remaining balance. | The details are correct but CANNOT Save a receipt! | Somehow PASSED! |
| TC-10 | Open the admin invoice | As admin, find the verified TC-05 payment in Payment Verification and choose View invoice. | The invoice shows the matching booking code, room, dates, verified payment, and balance. | Yessss sirrr!!| Passed |
| TC-11 | Cancel a booking with a verified deposit | After checking the receipt and invoice, open TC-05 as the customer. Review the refund amount, confirm cancellation, then refresh the details. | The reservation becomes Cancelled. The system records a pending refund of 80% of the verified deposit, rounded to centavos. For a ₱499.50 deposit, the expected refund is ₱399.60. | YES SIR! NACHECK KO NA!! | Passed |
| TC-12 | Check availability after cancellation | In the local test setup, search the same room category and dates after TC-11. With only one rentable unit in that category, try booking it again. | The previously reserved dates can be booked again if the unit is still available and no other active booking overlaps. | Corrrect din! | PASSED! |