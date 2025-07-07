# Room API Documentation

## Base URL
`api/room`

## Endpoints

### Get All Rooms
- **URL**: `/`
- **Method**: `GET`
- **Description**: Retrieves all rooms
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Rooms retrieved successfully",
    "data": [
      {
        "id": 1,
        "room_number": "101",
        "room_type_id": 1,
        "floor": 1,
        "status": "available",
        "amenities": [1, 2, 3]
      }
    ]
  }
  ```

### Get Room by ID
- **URL**: `/:id`
- **Method**: `GET`
- **Description**: Retrieves a specific room by ID
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room retrieved successfully",
    "data": {
      "id": 1,
      "room_number": "101",
      "room_type_id": 1,
      "floor": 1,
      "status": "available",
      "amenities": [1, 2, 3]
    }
  }
  ```

### Create Room
- **URL**: `/`
- **Method**: `POST`
- **Description**: Creates a new room
- **Request Body**:
  ```json
  {
    "room_number": "102",
    "room_type_id": 1,
    "floor": 1,
    "amenities": [1, 2, 3]
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room created successfully",
    "data": {
      "id": 2,
      "room_number": "102",
      "room_type_id": 1,
      "floor": 1,
      "status": "available",
      "amenities": [1, 2, 3]
    }
  }
  ```

### Update Room
- **URL**: `/:id`
- **Method**: `PUT`
- **Description**: Updates an existing room
- **Request Body**:
  ```json
  {
    "status": "maintenance",
    "amenities": [1, 2, 3, 4]
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room updated successfully",
    "data": {
      "id": 2,
      "room_number": "102",
      "room_type_id": 1,
      "floor": 1,
      "status": "maintenance",
      "amenities": [1, 2, 3, 4]
    }
  }
  ```

### Delete Room
- **URL**: `/:id`
- **Method**: `DELETE`
- **Description**: Deletes a room
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Room deleted successfully"
  }
  ```

## Error Responses

### Authentication Error
```json
{
  "status": 0,
  "message": "Authentication failed"
}
```

### Required Parameters Missing
```json
{
  "status": 102,
  "message": "Required parameters are missing"
}
```

### Restricted Access
```json
{
  "status": 104,
  "message": "Access restricted"
}
```

### General Error
```json
{
  "status": 404,
  "message": "An error occurred while processing your request"
}
``` 