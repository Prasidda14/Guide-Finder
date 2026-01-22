# Tourist Guide Booking System

## Overview
This booking system allows travellers to book guides and guides to manage their bookings with real-time updates and notifications.

## Features

### For Travellers:
1. **Browse Guides** - View all available guides with their profiles, ratings, and pricing
2. **Book a Guide** - Request a booking by selecting:
   - Start date
   - Duration (number of days)
   - Trip details (optional notes)
3. **View Bookings** - See all booking requests with status:
   - **Pending**: Waiting for guide approval
   - **Accepted**: Confirmed booking with guide contact info
   - **Rejected**: Guide declined the request
   - **Completed**: Trip finished
4. **Automatic Availability Check** - System checks if guide is available for selected dates
5. **Real-time Updates** - Dashboard auto-refreshes every 30 seconds

### For Guides:
1. **Receive Booking Requests** - Travellers can request bookings
2. **View Traveller Details** - See traveller's name, email, gender, and trip requirements
3. **Manage Bookings** - Accept or reject requests
4. **Notification Badge** - Red dot appears in header when new requests arrive
5. **Track Bookings** - View pending, accepted, and all bookings in separate tabs
6. **Mark as Completed** - Mark finished trips as completed

## How It Works

### Booking Flow:
1. Traveller clicks "Book This Guide" button
2. Fills in booking form (date, duration, details)
3. System checks guide availability
4. Booking request sent with status "pending"
5. Guide receives notification
6. Guide reviews traveller details and accepts/rejects
7. If accepted:
   - Traveller gets confirmation
   - Guide and traveller can see each other's contact info
   - Dates are blocked for that guide
8. If rejected:
   - Traveller is notified
   - Can try different dates or another guide

### Availability System:
- When a guide accepts a booking, those dates become unavailable
- System prevents double-booking by checking for conflicts
- Travellers see real-time availability when selecting dates

### Real-time Updates:
- Dashboards auto-refresh every 30 seconds
- Guides see notification badge for pending requests
- Status updates reflect immediately after acceptance/rejection

## Database Tables

### `bookings` Table:
- `id` - Unique booking ID
- `traveller_id` - User ID of traveller
- `guide_id` - User ID of guide
- `booking_date` - Start date
- `duration_days` - Number of days
- `total_cost` - Calculated cost (daily_charge × duration)
- `status` - pending/accepted/rejected/completed/cancelled
- `trip_details` - Optional trip information
- `created_at` - When booking was requested
- `updated_at` - Last modification time

## API Endpoints (booking_handler.php)

### Actions:
1. `create_booking` - Create new booking request (traveller only)
2. `update_status` - Accept/reject/complete booking (guide only)
3. `get_bookings` - Fetch user's bookings
4. `get_pending_count` - Get count of pending requests (guide only)
5. `check_availability` - Check if guide is available for dates

## Error Handling

- **Not logged in**: Redirects to login page
- **Wrong user type**: Shows error message
- **Invalid dates**: Prevents booking submission
- **Guide unavailable**: Shows availability message
- **Database errors**: Returns error response with message

## Security Features

- Session-based authentication
- User type verification (traveller/guide)
- SQL injection protection (prepared statements)
- Input validation
- CSRF protection through session validation

## Cost Calculation

- Cost = Guide's Daily Charge × Duration (days)
- Displayed in both USD and NPR
- Uses conversion rate: 1 USD = 143 NPR
- Updates automatically when duration changes

## Future Enhancements (Optional)

1. Payment integration
2. Review and rating system after completed trips
3. Email notifications
4. Calendar view for guide availability
5. Booking cancellation with refund policy
6. Multiple traveller support
7. Guide schedule management
8. Trip itinerary builder
9. Chat system between traveller and guide
10. Photo gallery for completed trips
