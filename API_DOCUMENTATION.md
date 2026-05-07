# DineNerve Backend API Documentation

**Version:** 1.0  
**Base URL:** `http://your-domain.com/api`  
**Authentication:** JWT Bearer Token

---

## Table of Contents
1. [Authentication](#authentication)
2. [Branches](#branches)
3. [Staff Management](#staff-management)
4. [Menu Categories](#menu-categories)
5. [Menu Items](#menu-items)
6. [Common Response Formats](#common-response-formats)
7. [Error Codes](#error-codes)

---

## Authentication

All API endpoints except registration and login require JWT authentication. Include the token in the Authorization header:

```
Authorization: Bearer {your_jwt_token}
```

### Register User

**Endpoint:** `POST /api/auth/register`  
**Access:** Public  
**Description:** Register a new user account

**Request Body:**
```json
{
  "name": "string (required, max:255)",
  "email": "string (required, email, unique)",
  "phone": "string (required, max:20)",
  "password": "string (required, min:8)",
  "password_confirmation": "string (required, same as password)",
  "role": "string (optional, default: customer)"
}
```

**Role Options:** `owner`, `manager`, `cashier`, `waiter`, `chef`, `inventory_manager`, `delivery_rider`, `customer`

**Success Response (201):**
```json
{
  "success": true,
  "message": "User registered successfully",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "phone": "+1234567890",
      "role": "customer",
      "created_at": "2026-01-11T10:00:00.000000Z",
      "updated_at": "2026-01-11T10:00:00.000000Z"
    },
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "token_type": "bearer",
    "expires_in": 3600
  }
}
```

**Error Response (422):**
```json
{
  "success": false,
  "message": "Validation errors",
  "errors": {
    "email": ["The email has already been taken."],
    "password": ["The password confirmation does not match."]
  }
}
```

---

### Login

**Endpoint:** `POST /api/auth/login`  
**Access:** Public  
**Description:** Login and receive JWT token

**Request Body:**
```json
{
  "email": "string (required, email)",
  "password": "string (required)"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "phone": "+1234567890",
      "role": "owner"
    },
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "token_type": "bearer",
    "expires_in": 3600
  }
}
```

**Error Response (401):**
```json
{
  "success": false,
  "message": "Invalid credentials"
}
```

---

### Logout

**Endpoint:** `POST /api/auth/logout`  
**Access:** Authenticated  
**Description:** Invalidate the current JWT token

**Success Response (200):**
```json
{
  "success": true,
  "message": "Successfully logged out"
}
```

---

### Refresh Token

**Endpoint:** `POST /api/auth/refresh`  
**Access:** Authenticated  
**Description:** Refresh the JWT token

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "token_type": "bearer",
    "expires_in": 3600
  }
}
```

---

### Get Current User

**Endpoint:** `GET /api/auth/me`  
**Access:** Authenticated  
**Description:** Get authenticated user details

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "phone": "+1234567890",
    "role": "owner",
    "created_at": "2026-01-11T10:00:00.000000Z",
    "updated_at": "2026-01-11T10:00:00.000000Z"
  }
}
```

---

## Branches

### List All Branches (Read-Only)

**Endpoint:** `GET /api/branches`  
**Access:** Authenticated  
**Description:** Get all branches with related counts

**Success Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Downtown Branch",
      "phone": "+1234567890",
      "address": "123 Main St",
      "city": "New York",
      "is_active": true,
      "areas_count": 3,
      "tables_count": 15,
      "orders_count": 245,
      "created_at": "2026-01-11T10:00:00.000000Z",
      "updated_at": "2026-01-11T10:00:00.000000Z"
    }
  ]
}
```

---

### Get Active Branches

**Endpoint:** `GET /api/branches/active`  
**Access:** Authenticated  
**Description:** Get only active branches

**Success Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Downtown Branch",
      "phone": "+1234567890",
      "address": "123 Main St",
      "city": "New York",
      "is_active": true
    }
  ]
}
```

---

### Get Branch Details

**Endpoint:** `GET /api/branches/{id}`  
**Access:** Authenticated  
**Description:** Get detailed information about a specific branch

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Downtown Branch",
    "phone": "+1234567890",
    "address": "123 Main St",
    "city": "New York",
    "is_active": true,
    "areas": [...],
    "tables": [...],
    "menu_categories": [...],
    "orders_count": 245,
    "inventory_items_count": 120,
    "created_at": "2026-01-11T10:00:00.000000Z",
    "updated_at": "2026-01-11T10:00:00.000000Z"
  }
}
```

**Error Response (404):**
```json
{
  "success": false,
  "message": "Branch not found"
}
```

---

### Create Branch (Owner Only)

**Endpoint:** `POST /api/admin/branches`  
**Access:** Owner  
**Description:** Create a new branch

**Request Body:**
```json
{
  "name": "string (required, max:255)",
  "phone": "string (optional, max:20)",
  "address": "string (optional, max:500)",
  "city": "string (optional, max:100)",
  "is_active": "boolean (optional, default: true)"
}
```

**Success Response (201):**
```json
{
  "success": true,
  "message": "Branch created successfully",
  "data": {
    "id": 1,
    "name": "Downtown Branch",
    "phone": "+1234567890",
    "address": "123 Main St",
    "city": "New York",
    "is_active": true,
    "created_at": "2026-01-11T10:00:00.000000Z",
    "updated_at": "2026-01-11T10:00:00.000000Z"
  }
}
```

**Error Response (422):**
```json
{
  "success": false,
  "message": "Validation errors",
  "errors": {
    "name": ["The name field is required."]
  }
}
```

---

### Update Branch (Owner Only)

**Endpoint:** `PUT /api/admin/branches/{id}`  
**Access:** Owner  
**Description:** Update an existing branch

**Request Body:**
```json
{
  "name": "string (optional, max:255)",
  "phone": "string (optional, max:20)",
  "address": "string (optional, max:500)",
  "city": "string (optional, max:100)",
  "is_active": "boolean (optional)"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "message": "Branch updated successfully",
  "data": {
    "id": 1,
    "name": "Updated Branch Name",
    "phone": "+1234567890",
    "address": "123 Main St",
    "city": "New York",
    "is_active": true,
    "updated_at": "2026-01-11T11:00:00.000000Z"
  }
}
```

**Error Response (404):**
```json
{
  "success": false,
  "message": "Branch not found"
}
```

---

### Delete Branch (Owner Only)

**Endpoint:** `DELETE /api/admin/branches/{id}`  
**Access:** Owner  
**Description:** Delete a branch (soft delete by setting is_active to false)

**Success Response (200):**
```json
{
  "success": true,
  "message": "Branch deleted successfully"
}
```

**Error Response (404):**
```json
{
  "success": false,
  "message": "Branch not found"
}
```

---

### Activate/Deactivate Branch (Owner Only)

**Endpoint:** `POST /api/admin/branches/{id}/activate`  
**Access:** Owner  
**Description:** Toggle branch active status

**Request Body:**
```json
{
  "is_active": "boolean (required)"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "message": "Branch status updated successfully",
  "data": {
    "id": 1,
    "name": "Downtown Branch",
    "is_active": false
  }
}
```

---

## Staff Management

### List All Staff (Read-Only)

**Endpoint:** `GET /api/staff`  
**Access:** Owner, Manager, Staff roles only  
**Description:** Get all staff members with optional filters

**Query Parameters:**
- `branch_id` (optional): Filter by branch ID
- `is_active` (optional): Filter by active status (true/false)

**Success Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "user_id": 5,
      "branch_id": 1,
      "employee_code": "EMP001",
      "designation": "Head Waiter",
      "salary": 50000,
      "joined_at": "2026-01-01",
      "is_active": true,
      "user": {
        "id": 5,
        "name": "Jane Smith",
        "email": "jane@example.com",
        "phone": "+1234567890",
        "role": "waiter"
      },
      "branch": {
        "id": 1,
        "name": "Downtown Branch"
      },
      "created_at": "2026-01-11T10:00:00.000000Z"
    }
  ]
}
```

---

### Get Staff by Branch

**Endpoint:** `GET /api/staff/branch/{branchId}`  
**Access:** Owner, Manager, Staff roles only  
**Description:** Get all active staff members for a specific branch

**Success Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "user": {
        "name": "Jane Smith",
        "role": "waiter"
      },
      "designation": "Head Waiter",
      "is_active": true
    }
  ]
}
```

---

### Get Staff Details

**Endpoint:** `GET /api/staff/{id}`  
**Access:** Owner, Manager, Staff roles only  
**Description:** Get detailed information about a staff member

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "user_id": 5,
    "branch_id": 1,
    "employee_code": "EMP001",
    "designation": "Head Waiter",
    "salary": 50000,
    "joined_at": "2026-01-01",
    "is_active": true,
    "user": {
      "id": 5,
      "name": "Jane Smith",
      "email": "jane@example.com",
      "phone": "+1234567890",
      "role": "waiter"
    },
    "branch": {
      "id": 1,
      "name": "Downtown Branch",
      "address": "123 Main St",
      "city": "New York"
    }
  }
}
```

**Error Response (404):**
```json
{
  "success": false,
  "message": "Staff member not found"
}
```

---

### Get Current Staff Profile

**Endpoint:** `GET /api/staff/me`  
**Access:** Staff roles only (owner, manager, cashier, waiter, chef, inventory_manager, delivery_rider)  
**Description:** Get the authenticated staff member's profile

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "employee_code": "EMP001",
    "designation": "Head Waiter",
    "salary": 50000,
    "joined_at": "2026-01-01",
    "branch": {
      "id": 1,
      "name": "Downtown Branch"
    },
    "user": {
      "name": "Jane Smith",
      "email": "jane@example.com",
      "role": "waiter"
    }
  }
}
```

**Error Response (404):**
```json
{
  "success": false,
  "message": "Staff profile not found for this user"
}
```

---

### Create Staff Member (Owner/Manager)

**Endpoint:** `POST /api/admin/staff` (Owner only)  
**Endpoint:** `POST /api/manager/staff` (Owner + Manager)  
**Description:** Create a new staff member with user account

**Request Body:**
```json
{
  "name": "string (required, max:255)",
  "email": "string (required, email, unique)",
  "phone": "string (required, max:20)",
  "password": "string (required, min:8)",
  "role": "string (required)",
  "branch_id": "integer (optional, exists in branches)",
  "employee_code": "string (optional, max:50)",
  "designation": "string (optional, max:100)",
  "salary": "number (optional, min:0)",
  "joined_at": "date (optional, format: YYYY-MM-DD)"
}
```

**Allowed Roles:** `manager`, `cashier`, `waiter`, `chef`, `inventory_manager`, `delivery_rider`

**Success Response (201):**
```json
{
  "success": true,
  "message": "Staff member created successfully",
  "data": {
    "id": 1,
    "user_id": 5,
    "branch_id": 1,
    "employee_code": "EMP001",
    "designation": "Head Waiter",
    "salary": 50000,
    "joined_at": "2026-01-01",
    "is_active": true,
    "user": {
      "id": 5,
      "name": "Jane Smith",
      "email": "jane@example.com",
      "phone": "+1234567890",
      "role": "waiter"
    },
    "branch": {
      "id": 1,
      "name": "Downtown Branch"
    }
  }
}
```

**Error Response (422):**
```json
{
  "success": false,
  "message": "Validation errors",
  "errors": {
    "email": ["The email has already been taken."],
    "role": ["The selected role is invalid."]
  }
}
```

**Error Response (500):**
```json
{
  "success": false,
  "message": "Failed to create staff member",
  "error": "Database transaction error message"
}
```

---

### Update Staff Member (Owner/Manager)

**Endpoint:** `PUT /api/admin/staff/{id}`  
**Endpoint:** `PUT /api/manager/staff/{id}`  
**Description:** Update staff member details

**Request Body:**
```json
{
  "name": "string (optional, max:255)",
  "phone": "string (optional, max:20)",
  "branch_id": "integer (optional)",
  "employee_code": "string (optional, max:50)",
  "designation": "string (optional, max:100)",
  "salary": "number (optional, min:0)"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "message": "Staff member updated successfully",
  "data": {
    "id": 1,
    "designation": "Senior Waiter",
    "salary": 55000,
    "user": {
      "name": "Jane Smith Updated"
    }
  }
}
```

**Error Response (404):**
```json
{
  "success": false,
  "message": "Staff member not found"
}
```

---

### Delete Staff Member (Owner/Manager)

**Endpoint:** `DELETE /api/admin/staff/{id}`  
**Endpoint:** `DELETE /api/manager/staff/{id}`  
**Description:** Soft delete a staff member (sets is_active to false)

**Success Response (200):**
```json
{
  "success": true,
  "message": "Staff member deleted successfully"
}
```

---

### Activate/Deactivate Staff (Owner/Manager)

**Endpoint:** `POST /api/admin/staff/{id}/activate`  
**Endpoint:** `POST /api/manager/staff/{id}/activate`  
**Description:** Toggle staff member active status

**Request Body:**
```json
{
  "is_active": "boolean (required)"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "message": "Staff status updated successfully",
  "data": {
    "id": 1,
    "is_active": false
  }
}
```

---

## Menu Categories

### List All Categories (Read-Only)

**Endpoint:** `GET /api/menu/categories`  
**Access:** Authenticated  
**Description:** Get all menu categories with optional filters

**Query Parameters:**
- `branch_id` (optional): Filter by branch ID
- `is_active` (optional): Filter by active status (true/false)

**Success Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Appetizers",
      "description": "Start your meal right",
      "branch_id": 1,
      "sort_order": 1,
      "is_active": true,
      "items_count": 12,
      "branch": {
        "id": 1,
        "name": "Downtown Branch"
      },
      "created_at": "2026-01-11T10:00:00.000000Z"
    }
  ]
}
```

---

### Get Categories by Branch

**Endpoint:** `GET /api/menu/categories/branch/{branchId}`  
**Access:** Authenticated  
**Description:** Get all active categories for a specific branch

**Success Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Appetizers",
      "sort_order": 1,
      "items_count": 12
    }
  ]
}
```

---

### Get Category Details

**Endpoint:** `GET /api/menu/categories/{id}`  
**Access:** Authenticated  
**Description:** Get detailed information about a category with available items

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Appetizers",
    "description": "Start your meal right",
    "branch_id": 1,
    "sort_order": 1,
    "is_active": true,
    "branch": {
      "id": 1,
      "name": "Downtown Branch"
    },
    "items": [
      {
        "id": 1,
        "name": "Spring Rolls",
        "base_price": 8.99,
        "is_available": true,
        "is_veg": true
      }
    ]
  }
}
```

**Error Response (404):**
```json
{
  "success": false,
  "message": "Menu category not found"
}
```

---

### Create Category (Owner/Manager)

**Endpoint:** `POST /api/admin/menu/categories`  
**Endpoint:** `POST /api/manager/menu/categories`  
**Description:** Create a new menu category

**Request Body:**
```json
{
  "name": "string (required, max:255)",
  "description": "string (optional, max:500)",
  "branch_id": "integer (optional, exists in branches)",
  "sort_order": "integer (optional, min:0, default:0)",
  "is_active": "boolean (optional, default:true)"
}
```

**Success Response (201):**
```json
{
  "success": true,
  "message": "Menu category created successfully",
  "data": {
    "id": 1,
    "name": "Appetizers",
    "description": "Start your meal right",
    "branch_id": 1,
    "sort_order": 1,
    "is_active": true,
    "branch": {
      "id": 1,
      "name": "Downtown Branch"
    },
    "created_at": "2026-01-11T10:00:00.000000Z"
  }
}
```

**Error Response (422):**
```json
{
  "success": false,
  "message": "Validation errors",
  "errors": {
    "name": ["The name field is required."]
  }
}
```

---

### Update Category (Owner/Manager)

**Endpoint:** `PUT /api/admin/menu/categories/{id}`  
**Endpoint:** `PUT /api/manager/menu/categories/{id}`  
**Description:** Update a menu category

**Request Body:**
```json
{
  "name": "string (optional, max:255)",
  "description": "string (optional, max:500)",
  "branch_id": "integer (optional)",
  "sort_order": "integer (optional, min:0)",
  "is_active": "boolean (optional)"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "message": "Menu category updated successfully",
  "data": {
    "id": 1,
    "name": "Updated Category Name",
    "sort_order": 2
  }
}
```

---

### Delete Category (Owner/Manager)

**Endpoint:** `DELETE /api/admin/menu/categories/{id}`  
**Endpoint:** `DELETE /api/manager/menu/categories/{id}`  
**Description:** Soft delete a category (sets is_active to false)

**Success Response (200):**
```json
{
  "success": true,
  "message": "Menu category deleted successfully"
}
```

---

### Activate/Deactivate Category (Owner/Manager)

**Endpoint:** `POST /api/admin/menu/categories/{id}/activate`  
**Endpoint:** `POST /api/manager/menu/categories/{id}/activate`  
**Description:** Toggle category active status

**Request Body:**
```json
{
  "is_active": "boolean (required)"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "message": "Category status updated successfully",
  "data": {
    "id": 1,
    "is_active": false
  }
}
```

---

## Menu Items

### List All Menu Items (Read-Only)

**Endpoint:** `GET /api/menu/items`  
**Access:** Authenticated  
**Description:** Get all menu items with optional filters

**Query Parameters:**
- `category_id` (optional): Filter by category ID
- `is_available` (optional): Filter by availability (true/false)
- `is_veg` (optional): Filter by vegetarian status (true/false)
- `search` (optional): Search by item name

**Success Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "menu_category_id": 1,
      "name": "Spring Rolls",
      "slug": "spring-rolls",
      "description": "Crispy vegetable spring rolls served with sweet chili sauce",
      "base_price": 8.99,
      "image_path": "/images/spring-rolls.jpg",
      "is_available": true,
      "is_veg": true,
      "spice_level": "mild",
      "category": {
        "id": 1,
        "name": "Appetizers"
      },
      "variants": [
        {
          "id": 1,
          "name": "Regular (4 pcs)",
          "price": 8.99,
          "is_available": true
        },
        {
          "id": 2,
          "name": "Large (6 pcs)",
          "price": 12.99,
          "is_available": true
        }
      ],
      "addons": [
        {
          "id": 1,
          "name": "Extra Sauce",
          "price": 1.00,
          "is_required": false,
          "is_multiple": true
        }
      ],
      "created_at": "2026-01-11T10:00:00.000000Z"
    }
  ]
}
```

---

### Get Menu Item Details

**Endpoint:** `GET /api/menu/items/{id}`  
**Access:** Authenticated  
**Description:** Get detailed information about a menu item

**Success Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "menu_category_id": 1,
    "name": "Spring Rolls",
    "slug": "spring-rolls",
    "description": "Crispy vegetable spring rolls served with sweet chili sauce",
    "base_price": 8.99,
    "image_path": "/images/spring-rolls.jpg",
    "is_available": true,
    "is_veg": true,
    "spice_level": "mild",
    "category": {
      "id": 1,
      "name": "Appetizers",
      "branch_id": 1
    },
    "variants": [...],
    "addons": [...]
  }
}
```

**Error Response (404):**
```json
{
  "success": false,
  "message": "Menu item not found"
}
```

---

### Create Menu Item with Variants & Addons (Owner/Manager)

**Endpoint:** `POST /api/admin/menu/items`  
**Endpoint:** `POST /api/manager/menu/items`  
**Description:** Create a new menu item with optional variants and addons

**Request Body:**
```json
{
  "menu_category_id": "integer (required, exists in menu_categories)",
  "name": "string (required, max:255)",
  "description": "string (optional)",
  "base_price": "number (required, min:0)",
  "image_path": "string (optional, max:500)",
  "is_available": "boolean (optional, default:true)",
  "is_veg": "boolean (optional, default:false)",
  "spice_level": "string (optional: mild, medium, hot, extra_hot)",
  "variants": [
    {
      "name": "string (required, max:100)",
      "price": "number (required, min:0)",
      "is_available": "boolean (optional, default:true)"
    }
  ],
  "addons": [
    {
      "name": "string (required, max:100)",
      "price": "number (required, min:0)",
      "is_required": "boolean (optional, default:false)",
      "is_multiple": "boolean (optional, default:true)"
    }
  ]
}
```

**Example Request:**
```json
{
  "menu_category_id": 1,
  "name": "Chicken Tikka Masala",
  "description": "Tender chicken in creamy tomato sauce",
  "base_price": 15.99,
  "is_available": true,
  "is_veg": false,
  "spice_level": "medium",
  "variants": [
    {
      "name": "Regular",
      "price": 15.99,
      "is_available": true
    },
    {
      "name": "Large",
      "price": 19.99,
      "is_available": true
    }
  ],
  "addons": [
    {
      "name": "Extra Rice",
      "price": 3.00,
      "is_required": false,
      "is_multiple": false
    },
    {
      "name": "Naan Bread",
      "price": 2.50,
      "is_required": false,
      "is_multiple": true
    }
  ]
}
```

**Success Response (201):**
```json
{
  "success": true,
  "message": "Menu item created successfully",
  "data": {
    "id": 1,
    "menu_category_id": 1,
    "name": "Chicken Tikka Masala",
    "slug": "chicken-tikka-masala",
    "description": "Tender chicken in creamy tomato sauce",
    "base_price": 15.99,
    "is_available": true,
    "is_veg": false,
    "spice_level": "medium",
    "category": {
      "id": 1,
      "name": "Main Course"
    },
    "variants": [
      {
        "id": 1,
        "name": "Regular",
        "price": 15.99,
        "is_available": true
      },
      {
        "id": 2,
        "name": "Large",
        "price": 19.99,
        "is_available": true
      }
    ],
    "addons": [
      {
        "id": 1,
        "name": "Extra Rice",
        "price": 3.00,
        "is_required": false,
        "is_multiple": false
      }
    ],
    "created_at": "2026-01-11T10:00:00.000000Z"
  }
}
```

**Error Response (422):**
```json
{
  "success": false,
  "message": "Validation errors",
  "errors": {
    "name": ["The name field is required."],
    "base_price": ["The base price must be at least 0."],
    "variants.0.price": ["The price field is required."]
  }
}
```

**Error Response (500):**
```json
{
  "success": false,
  "message": "Failed to create menu item",
  "error": "Database transaction error message"
}
```

---

### Update Menu Item (Owner/Manager)

**Endpoint:** `PUT /api/admin/menu/items/{id}`  
**Endpoint:** `PUT /api/manager/menu/items/{id}`  
**Description:** Update a menu item (does not update variants/addons, use separate endpoints)

**Request Body:**
```json
{
  "menu_category_id": "integer (optional)",
  "name": "string (optional, max:255)",
  "description": "string (optional)",
  "base_price": "number (optional, min:0)",
  "image_path": "string (optional, max:500)",
  "is_available": "boolean (optional)",
  "is_veg": "boolean (optional)",
  "spice_level": "string (optional)"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "message": "Menu item updated successfully",
  "data": {
    "id": 1,
    "name": "Updated Item Name",
    "base_price": 16.99
  }
}
```

---

### Delete Menu Item (Owner/Manager)

**Endpoint:** `DELETE /api/admin/menu/items/{id}`  
**Endpoint:** `DELETE /api/manager/menu/items/{id}`  
**Description:** Soft delete a menu item (sets is_available to false)

**Success Response (200):**
```json
{
  "success": true,
  "message": "Menu item deleted successfully"
}
```

---

### Toggle Item Availability (Owner/Manager)

**Endpoint:** `POST /api/admin/menu/items/{id}/toggle-availability`  
**Endpoint:** `POST /api/manager/menu/items/{id}/toggle-availability`  
**Description:** Toggle menu item availability status

**Request Body:**
```json
{
  "is_available": "boolean (required)"
}
```

**Success Response (200):**
```json
{
  "success": true,
  "message": "Item availability updated successfully",
  "data": {
    "id": 1,
    "is_available": false
  }
}
```

---

### Add Variant to Item (Owner/Manager)

**Endpoint:** `POST /api/admin/menu/items/{itemId}/variants`  
**Endpoint:** `POST /api/manager/menu/items/{itemId}/variants`  
**Description:** Add a new variant to an existing menu item

**Request Body:**
```json
{
  "name": "string (required, max:100)",
  "price": "number (required, min:0)",
  "is_available": "boolean (optional, default:true)"
}
```

**Success Response (201):**
```json
{
  "success": true,
  "message": "Variant added successfully",
  "data": {
    "id": 3,
    "menu_item_id": 1,
    "name": "Extra Large",
    "price": 22.99,
    "is_available": true,
    "created_at": "2026-01-11T10:00:00.000000Z"
  }
}
```

**Error Response (404):**
```json
{
  "success": false,
  "message": "Menu item not found"
}
```

---

### Add Addon to Item (Owner/Manager)

**Endpoint:** `POST /api/admin/menu/items/{itemId}/addons`  
**Endpoint:** `POST /api/manager/menu/items/{itemId}/addons`  
**Description:** Add a new addon to an existing menu item

**Request Body:**
```json
{
  "name": "string (required, max:100)",
  "price": "number (required, min:0)",
  "is_required": "boolean (optional, default:false)",
  "is_multiple": "boolean (optional, default:true)"
}
```

**Success Response (201):**
```json
{
  "success": true,
  "message": "Addon added successfully",
  "data": {
    "id": 2,
    "menu_item_id": 1,
    "name": "Garlic Naan",
    "price": 3.00,
    "is_required": false,
    "is_multiple": true,
    "created_at": "2026-01-11T10:00:00.000000Z"
  }
}
```

---

## Common Response Formats

### Success Response Structure
```json
{
  "success": true,
  "message": "Operation description",
  "data": { /* Response data */ }
}
```

### Error Response Structure
```json
{
  "success": false,
  "message": "Error description",
  "errors": { /* Validation errors (if applicable) */ }
}
```

---

## Error Codes

| Code | Description |
|------|-------------|
| 200  | Success - Request completed successfully |
| 201  | Created - Resource created successfully |
| 401  | Unauthorized - Invalid or missing authentication token |
| 403  | Forbidden - User doesn't have permission for this action |
| 404  | Not Found - Requested resource doesn't exist |
| 422  | Unprocessable Entity - Validation errors |
| 500  | Internal Server Error - Server-side error |

---

## Authorization Roles

| Role | Access Level | Routes |
|------|-------------|--------|
| **owner** | Full access | `/api/admin/*` + all routes |
| **manager** | Branch management | `/api/manager/*` + read routes |
| **cashier** | POS operations | `/api/staff/*` (orders, payments) |
| **waiter** | Order taking | `/api/staff/*` (orders, tables) |
| **chef** | Kitchen operations | `/api/staff/*` (order status) |
| **inventory_manager** | Stock management | `/api/staff/*` (inventory) |
| **delivery_rider** | Delivery orders | `/api/staff/*` (delivery orders) |
| **customer** | Customer operations | `/api/customer/*` (cart, orders) |

---

## Rate Limiting

- **Default:** 60 requests per minute per IP
- **Authentication:** 100 requests per minute per authenticated user
- Headers returned: `X-RateLimit-Limit`, `X-RateLimit-Remaining`, `X-RateLimit-Reset`

---

## Notes

1. All timestamps are in UTC format (ISO 8601)
2. Dates should be sent in `YYYY-MM-DD` format
3. Prices are stored as decimal numbers (e.g., 15.99)
4. Soft deletes are used - resources are marked inactive instead of being deleted
5. JWT tokens expire in 60 minutes by default
6. Include `Accept: application/json` header in all requests
7. Use `Content-Type: application/json` for POST/PUT requests

---

**Last Updated:** January 11, 2026  
**API Version:** 1.0.0
