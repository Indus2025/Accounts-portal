import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AddtobucketComponent } from './addtobucket.component';

describe('AddtobucketComponent', () => {
  let component: AddtobucketComponent;
  let fixture: ComponentFixture<AddtobucketComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ AddtobucketComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(AddtobucketComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
