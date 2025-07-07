# Booking Approvals API Documentation

## Overview
This document outlines the API endpoints for managing booking approvals in the hotel management system. The system handles various types of booking modifications that require approval, such as discounted bookings, room changes, and check-in/out modifications.

## Base URL
```
https://bwami-hms-api-test.mastermauzo.co.tz/api/booking
```

## Authentication
All endpoints require authentication using Bearer token:
```
Authorization: Bearer your-token-here
```

## Endpoints

### 1. Get Pending Approvals
Retrieves all pending booking modifications that require approval.

**Endpoint:** `GET /approvals`

**Query Parameters:**
- `status` (optional): Filter by approval status
  - Values: `requested`, `verified`, `approved`, `rejected`
  - Default: `requested`
- `type` (optional): Filter by modification type
  - Values: `discounted_booking`, `room_change`, `checkin_cancellation`, `late_checkout`
- `from_date` (optional): Filter by request date (YYYY-MM-DD)
- `to_date` (optional): Filter by request date (YYYY-MM-DD)

**Response:**
```json
{
    "status": 100,
    "message": "Approvals retrieved successfully",
    "data": [
        {
            "id": 1,
            "booking_id": 37,
            "modification_type": "discounted_booking",
            "old_room_id": null,
            "new_room_id": 2,
            "old_rate": 60000.00,
            "new_rate": 57000.00,
            "base_rate": 60000.00,
            "price_difference": 15000.00,
            "rate_difference": 3000.00,
            "discount_rate": 5.00,
            "requested_by": {
                "id": 5,
                "name": "John Doe"
            },
            "requested_at": "2025-06-10 19:49:09",
            "status": "requested",
            "comments": "Discount request: 5% off base rate of 60,000.00. New rate: 57,000.00. Total savings: 15,000.00",
            "booking": {
                "id": 37,
                "guest_name": "John Smith",
                "phone": "1234567890",
                "check_in": "2025-06-10",
                "check_out": "2025-06-15",
                "room": {
                    "id": 2,
                    "room_number": "101",
                    "room_type": "Deluxe"
                }
            },
            "booking_details": [
                {
                    "id": 17,
                    "booking_date": "2025-06-10",
                    "status": "requested",
                    "rate": 57000.00,
                    "base_rate": 60000.00
                }
                // ... more booking details
            ]
        }
        // ... more approvals
    ]
}
```

### 2. Get Approval Details
Retrieves detailed information about a specific approval request.

**Endpoint:** `GET /approvals/{id}`

**Response:**
```json
{
    "status": 100,
    "message": "Approval details retrieved successfully",
    "data": {
        "id": 1,
        "booking_id": 37,
        "modification_type": "discounted_booking",
        "old_room_id": null,
        "new_room_id": 2,
        "old_rate": 60000.00,
        "new_rate": 57000.00,
        "base_rate": 60000.00,
        "price_difference": 15000.00,
        "rate_difference": 3000.00,
        "discount_rate": 5.00,
        "requested_by": {
            "id": 5,
            "name": "John Doe"
        },
        "requested_at": "2025-06-10 19:49:09",
        "status": "requested",
        "comments": "Discount request: 5% off base rate of 60,000.00. New rate: 57,000.00. Total savings: 15,000.00",
        "booking": {
            "id": 37,
            "guest_name": "John Smith",
            "phone": "1234567890",
            "check_in": "2025-06-10",
            "check_out": "2025-06-15",
            "room": {
                "id": 2,
                "room_number": "101",
                "room_type": "Deluxe"
            }
        },
        "booking_details": [
            {
                "id": 17,
                "booking_date": "2025-06-10",
                "status": "requested",
                "rate": 57000.00,
                "base_rate": 60000.00
            }
            // ... more booking details
        ]
    }
}
```

### 3. Process Approval
Process (approve/reject) a booking modification request.

**Endpoint:** `POST /approvals/{id}/process`

**Request Body:**
```json
{
    "status": "approved", // or "rejected"
    "comments": "Approved after review of discount request"
}
```

**Response:**
```json
{
    "status": 100,
    "message": "Approval processed successfully",
    "data": {
        "id": 1,
        "status": "approved",
        "comments": "Approved after review of discount request",
        "processed_at": "2025-06-10 20:15:30",
        "processed_by": {
            "id": 1,
            "name": "Admin User"
        }
    }
}
```

## Status Flow
1. `requested` - Initial state when modification is created
2. `verified` - After initial verification (optional step)
3. `approved` - After approval is granted
4. `rejected` - If approval is denied

## Error Responses

### 401 Unauthorized
```json
{
    "status": 0,
    "message": "Authentication failed"
}
```

### 404 Not Found
```json
{
    "status": 404,
    "message": "Approval request not found"
}
```

### 422 Validation Error
```json
{
    "status": 422,
    "message": "Validation failed",
    "errors": {
        "status": ["The status field is required."],
        "comments": ["The comments field is required when status is rejected."]
    }
}
```

### 500 Server Error
```json
{
    "status": 500,
    "message": "An error occurred while processing the request",
    "error": "Error details"
}
``` 