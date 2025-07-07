# Amenity API Documentation

## Base URL
`api/amenity`

## Endpoints

### Get All Amenities
- **URL**: `/`
- **Method**: `GET`
- **Description**: Retrieves all amenities
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Amenities retrieved successfully",
    "data": [
      {
        "id": 1,
        "name": "WiFi",
        "description": "Free WiFi access",
        "icon": "wifi"
      }
    ]
  }
  ```

### Get Amenity by ID
- **URL**: `/:id`
- **Method**: `GET`
- **Description**: Retrieves a specific amenity by ID
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Amenity retrieved successfully",
    "data": {
      "id": 1,
      "name": "WiFi",
      "description": "Free WiFi access",
      "icon": "wifi"
    }
  }
  ```

### Create Amenity
- **URL**: `/`
- **Method**: `POST`
- **Description**: Creates a new amenity
- **Request Body**:
  ```json
  {
    "name": "Swimming Pool",
    "description": "Outdoor swimming pool",
    "icon": "pool"
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Amenity created successfully",
    "data": {
      "id": 2,
      "name": "Swimming Pool",
      "description": "Outdoor swimming pool",
      "icon": "pool"
    }
  }
  ```

### Update Amenity
- **URL**: `/:id`
- **Method**: `PUT`
- **Description**: Updates an existing amenity
- **Request Body**:
  ```json
  {
    "description": "Indoor and outdoor swimming pools"
  }
  ```
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Amenity updated successfully",
    "data": {
      "id": 2,
      "name": "Swimming Pool",
      "description": "Indoor and outdoor swimming pools",
      "icon": "pool"
    }
  }
  ```

### Delete Amenity
- **URL**: `/:id`
- **Method**: `DELETE`
- **Description**: Deletes an amenity
- **Response**:
  ```json
  {
    "status": 100,
    "message": "Amenity deleted successfully"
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