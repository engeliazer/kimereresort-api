# Room Availability Check API

This endpoint checks the availability of a room for a given date range.

## Endpoints

### Check Specific Room Availability
```
GET /api/booking/room-availability
```

#### Query Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| roomNumber | string | Yes | The room number to check |
| checkIn | string | Yes | Check-in date in YYYY-MM-DD format |
| checkOut | string | Yes | Check-out date in YYYY-MM-DD format |

#### Response

##### Success Response (200 OK)

```json
{
    "success": true,
    "data": {
        "isAvailable": boolean,
        "roomStatus": string,
        "conflictingBookings": [
            {
                "id": number,
                "guestName": string,
                "checkIn": string,
                "checkOut": string,
                "status": string
            }
        ],
        "roomDetails": {
            "number": string,
            "type": string,
            "currentStatus": string,
            "nextAvailableDate": string | null
        }
    }
}
```

### Check Available Rooms by Type
```
GET /api/room/available
```

#### Query Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| check_in | string | Yes | Check-in date in YYYY-MM-DD format |
| check_out | string | Yes | Check-out date in YYYY-MM-DD format |
| room_type | string | No | Filter available rooms by room type |

#### Response

##### Success Response (200 OK)

```json
{
    "status": 100,
    "message": "Available rooms retrieved successfully",
    "data": [
        {
            "id": number,
            "room_number": string,
            "room_type": string,
            "rate": number,
            "floor": number,
            "status": string,
            "amenities": [
                {
                    "id": number,
                    "name": string,
                    "description": string,
                    "icon": string
                }
            ]
        }
    ]
}
```

#### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| id | number | Unique identifier for the room |
| room_number | string | Room number |
| room_type | string | Type of room (e.g., Standard, Deluxe) |
| rate | number | Rate per night |
| floor | number | Floor number where the room is located |
| status | string | Current status of the room |
| amenities | array | List of amenities available in the room |

### Error Response (400 Bad Request)

```json
{
    "status": 102,
    "message": "Required parameters are missing"
}
```

### Error Response (404 Not Found)

```json
{
    "status": 404,
    "message": "No rooms available for the selected criteria"
}
```

## Example Requests

### Check Available Rooms

```http
GET /api/room/available?check_in=2024-03-20&check_out=2024-03-25
```

Response:
```json
{
    "status": 100,
    "message": "Available rooms retrieved successfully",
    "data": [
        {
            "id": 1,
            "room_number": "101",
            "room_type": "Standard",
            "rate": 100.00,
            "floor": 1,
            "status": "available",
            "amenities": [
                {
                    "id": 1,
                    "name": "WiFi",
                    "description": "Free WiFi access",
                    "icon": "wifi"
                }
            ]
        }
    ]
}
```

### Check Available Rooms by Type

```http
GET /api/room/available?check_in=2024-03-20&check_out=2024-03-25&room_type=Deluxe
```

Response:
```json
{
    "status": 100,
    "message": "Available rooms retrieved successfully",
    "data": [
        {
            "id": 2,
            "room_number": "201",
            "room_type": "Deluxe",
            "rate": 200.00,
            "floor": 2,
            "status": "available",
            "amenities": [
                {
                    "id": 1,
                    "name": "WiFi",
                    "description": "Free WiFi access",
                    "icon": "wifi"
                },
                {
                    "id": 2,
                    "name": "Mini Bar",
                    "description": "In-room mini bar",
                    "icon": "drink"
                }
            ]
        }
    ]
}
```

## Notes

1. The API checks for any existing bookings that overlap with the requested date range
2. A room is considered available if there are no conflicting bookings
3. All dates should be in YYYY-MM-DD format
4. The API validates that check_out date is after check_in date
5. When room_type is provided, only rooms of that type will be returned
6. The response includes room details and amenities for each available room 