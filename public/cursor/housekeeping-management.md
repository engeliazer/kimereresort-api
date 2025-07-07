# Housekeeping Management API Documentation

## Base URL
`api/housekeeping`

## Authentication
All endpoints require authentication using `auth:sanctum` middleware.

## Endpoints

### 1. Create Housekeeping Assignment
**Assign a housekeeper to a room for cleaning**

- **URL**: `/assignments`
- **Method**: `POST`
- **Description**: Creates a new housekeeping assignment for a room.
- **Request Body**:
  ```json
  {
    "room_id": 1,
    "assignee": 5,
    "materials": [
      {
        "id": 257,
        "quantity": 1
      },
      {
        "id": 307,
        "quantity": 2
      }
    ]
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Housekeeping assignment created successfully",
    "data": {
      "id": 1,
      "room": {
        "id": 1,
        "room_number": "101",
        "room_type": "Standard",
        "floor": 1
      },
      "assignee": {
        "id": 5,
        "name": "John Doe"
      },
      "status": "in progress",
      "materials": [
        {
          "id": 257,
          "quantity": 1,
          "name": "Cleaning Solution"
        },
        {
          "id": 307,
          "quantity": 2,
          "name": "Disposable Gloves"
        }
      ],
      "created_at": "2024-01-15 10:30:00"
    }
  }
  ```

### 2. Get Housekeeping Assignments
**Retrieve all housekeeping assignments for today**

- **URL**: `/assignments`
- **Method**: `GET`
- **Description**: Gets all housekeeping assignments for today with optional filtering.
- **Query Parameters**:
  - `status` (optional): Filter by status (`in progress`, `do not disturb`, `completed`)
  - `assignee` (optional): Filter by assignee user ID
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Housekeeping assignments retrieved successfully",
    "data": [
      {
        "id": 1,
        "room": {
          "id": 1,
          "room_number": "101",
          "room_type": "Standard",
          "floor": 1
        },
        "assignee": {
          "id": 5,
          "name": "John Doe"
        },
        "status": "in progress",
        "materials": [
          {
            "id": 257,
            "quantity": 1,
            "name": "Cleaning Solution"
          },
          {
            "id": 307,
            "quantity": 2,
            "name": "Disposable Gloves"
          }
        ],
        "created_at": "2024-01-15 10:30:00",
        "updated_at": "2024-01-15 10:30:00"
      }
    ]
  }
  ```

### 3. Update Materials
**Update materials for a housekeeping assignment**

- **URL**: `/assignments/{id}/materials`
- **Method**: `PUT`
- **Description**: Updates the materials array for a specific housekeeping assignment.
- **Request Body**:
  ```json
  {
    "materials": [
      {
        "id": 257,
        "quantity": 1
      },
      {
        "id": 307,
        "quantity": 2
      },
      {
        "id": 405,
        "quantity": 3
      }
    ]
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Housekeeping materials updated successfully",
    "data": {
      "id": 1,
      "materials": [
        {
          "id": 257,
          "quantity": 1,
          "name": "Cleaning Solution"
        },
        {
          "id": 307,
          "quantity": 2,
          "name": "Disposable Gloves"
        },
        {
          "id": 405,
          "quantity": 3,
          "name": "Air Freshener"
        }
      ],
      "updated_at": "2024-01-15 11:00:00"
    }
  }
  ```

### 4. Confirm Materials
**Confirm materials used for a housekeeping assignment**

- **URL**: `/assignments/{id}/confirm-materials`
- **Method**: `POST`
- **Description**: Confirms the materials that were actually used for a housekeeping assignment. This updates the materials list and adds notes about the confirmation.
- **Request Body**:
  ```json
  {
    "materials": [
      {
        "id": 1,
        "product_id": 257,
        "quantity": 2
      },
      {
        "id": 2,
        "product_id": 307,
        "quantity": 2
      }
    ],
    "notes": "Housekeeping materials for 1 room(s)"
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Housekeeping materials confirmed successfully",
    "data": {
      "id": 1,
      "materials": [
        {
          "id": 1,
          "product_id": 257,
          "quantity": 2,
          "name": "Cleaning Solution"
        },
        {
          "id": 2,
          "product_id": 307,
          "quantity": 2,
          "name": "Disposable Gloves"
        }
      ],
      "notes": "Housekeeping materials for 1 room(s)",
      "confirmed_at": "2024-01-15 12:00:00",
      "confirmed_by": 5
    }
  }
  ```

### 5. Update Status
**Update status for a housekeeping assignment**

- **URL**: `/assignments/{id}/status`
- **Method**: `PUT`
- **Description**: Updates the status of a housekeeping assignment. If status is "completed", room status is automatically updated to "available".
- **Request Body**:
  ```json
  {
    "status": "completed"
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Housekeeping status updated successfully",
    "data": {
      "id": 1,
      "status": "completed",
      "updated_at": "2024-01-15 11:30:00"
    }
  }
  ```

## Status Values

### Housekeeping Statuses
- `in progress` - Housekeeping work is currently being done
- `do not disturb` - Room should not be disturbed (e.g., guest requested privacy)
- `completed` - Housekeeping work is finished

## Error Responses

### Validation Error
```json
{
  "status": 102,
  "message": "Required parameters are missing",
  "errors": {
    "room_id": ["The room id field is required."],
    "assignee": ["The assignee field is required."],
    "materials": ["The materials must be an array."]
  }
}
```

### Assignment Not Found
```json
{
  "status": 404,
  "message": "No query results for model [App\\HotelManagement\\Models\\HouseKeeping] 1"
}
```

### Duplicate Assignment
```json
{
  "status": 400,
  "message": "Room already has an active housekeeping assignment"
}
```

### Invalid Status
```json
{
  "status": 102,
  "message": "Required parameters are missing",
  "errors": {
    "status": ["The selected status is invalid."]
  }
}
```

### Server Error
```json
{
  "status": 500,
  "message": "An error occurred while creating housekeeping assignment"
}
```

## Workflow Examples

### Complete Housekeeping Workflow
1. **Create assignment**:
   ```bash
   POST /api/housekeeping/assignments
   {
     "room_id": 1,
     "assignee": 5,
     "materials": [
       {
         "id": 257,
         "quantity": 1
       },
       {
         "id": 307,
         "quantity": 2
       }
     ]
   }
   ```

2. **Update materials** (if needed):
   ```bash
   PUT /api/housekeeping/assignments/1/materials
   {
     "materials": [
       {
         "id": 257,
         "quantity": 1
       },
       {
         "id": 307,
         "quantity": 2
       },
       {
         "id": 405,
         "quantity": 3
       }
     ]
   }
   ```

3. **Confirm materials used**:
   ```bash
   POST /api/housekeeping/assignments/1/confirm-materials
   {
     "materials": [
       {
         "id": 1,
         "product_id": 257,
         "quantity": 2
       },
       {
         "id": 2,
         "product_id": 307,
         "quantity": 2
       }
     ],
     "notes": "Housekeeping materials for 1 room(s)"
   }
   ```

4. **Update status to "do not disturb"** (if guest requests privacy):
   ```bash
   PUT /api/housekeeping/assignments/1/status
   {
     "status": "do not disturb"
   }
   ```

5. **Complete the assignment**:
   ```bash
   PUT /api/housekeeping/assignments/1/status
   {
     "status": "completed"
   }
   ```

### Get Assignments by Status
```bash
GET /api/housekeeping/assignments?status=in progress
```

### Get Assignments by Assignee
```bash
GET /api/housekeeping/assignments?assignee=5
```

## Notes

- **Materials**: Stored as JSON array of objects with `id`, `quantity`, and `name` fields. Product names are automatically fetched from the `products` table based on the material ID
- **Automatic Room Status Update**: When housekeeping status is set to "completed", the room status is automatically updated to "available"
- **Duplicate Prevention**: Only one active assignment per room per day is allowed
- **Session-based**: All assignments are tied to the current day's stock session
- **Audit Trail**: All changes are logged with timestamps and user information 